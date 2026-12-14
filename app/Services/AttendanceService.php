<?php

namespace App\Services;

use App\Models\Atendimento;
use App\Models\AtendimentoCodificado;
use App\Models\Contador;
use App\Models\HistoricoAtendimento;
use App\Models\Local;
use App\Models\Metadata;
use App\Models\PainelSenha;
use App\Models\Prioridade;
use App\Models\Servico;
use App\Models\ServicoUnidade;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AttendanceService
{
    public function __construct(
        private QueueService $queueService,
        private PanelService $panelService,
        private WebhookService $webhookService,
    ) {}

    public function getCurrentAttendance(Unidade $unidade, User $user): ?Atendimento
    {
        return Atendimento::with(['servico.subServicos', 'prioridade', 'cliente', 'local', 'codificados.servico'])
            ->where('unidade_id', $unidade->id)
            ->where('usuario_id', $user->id)
            ->whereIn('status', [Atendimento::STATUS_CHAMADO, Atendimento::STATUS_INICIADO])
            ->orderByDesc('dt_cha')
            ->first();
    }

    public function callNext(
        Unidade $unidade,
        User $user,
        Local $local,
        int $numLocal,
        string $tipoFila = 'todos',
        ?int $servicoId = null
    ): ?Atendimento {
        // If user already has an active ticket in 'chamado', recall it instead
        $current = $this->getCurrentAttendance($unidade, $user);
        if ($current) {
            if ($current->status === Atendimento::STATUS_CHAMADO) {
                return $this->callAgain($current);
            }
            throw ValidationException::withMessages(['atendimento' => 'Finish or redirect your current in-progress ticket first.']);
        }

        for ($attempt = 0; $attempt < 5; $attempt++) {
            $queue = $this->queueService->getQueueForAttendant($unidade, $user, $tipoFila, $servicoId);
            if ($queue->isEmpty()) {
                return null;
            }

            $candidate = $queue->first();

            $locked = DB::transaction(function () use ($candidate, $user, $local, $numLocal) {
                $ticket = Atendimento::with('prioridade')
                    ->where('id', $candidate->id)
                    ->where('status', Atendimento::STATUS_EMITIDA)
                    ->lockForUpdate()
                    ->first();

                if (!$ticket) {
                    return null;
                }

                $now = now();
                $ticket->update([
                    'usuario_id' => $user->id,
                    'local_id' => $local->id,
                    'num_local' => $numLocal,
                    'status' => Atendimento::STATUS_CHAMADO,
                    'dt_cha' => $now,
                    'tempo_espera' => $ticket->dt_cheg ? max(0, (int) $ticket->dt_cheg->diffInSeconds($now)) : 0,
                ]);

                return $ticket;
            });

            if ($locked) {
                $this->updatePrioritySwapCounter($unidade, $user, $locked);
                $this->panelService->pushCall($locked);
                $this->webhookService->dispatch('ticket.first_reply', ['id' => $locked->id, 'senha' => $locked->senha_formatada]);
                $this->webhookService->dispatch('ticket.called', ['id' => $locked->id, 'senha' => $locked->senha_formatada]);

                return $locked->fresh(['servico.subServicos', 'prioridade', 'cliente', 'local']);
            }
        }

        return null;
    }

    public function callSpecific(Atendimento $atendimento, User $user, Local $local, int $numLocal): Atendimento
    {
        $current = $this->getCurrentAttendance($atendimento->unidade, $user);
        if ($current) {
            throw ValidationException::withMessages(['atendimento' => 'You already have an active ticket in progress.']);
        }

        $ticket = DB::transaction(function () use ($atendimento, $user, $local, $numLocal) {
            $locked = Atendimento::with('prioridade')
                ->where('id', $atendimento->id)
                ->where('status', Atendimento::STATUS_EMITIDA)
                ->lockForUpdate()
                ->first();

            if (!$locked) {
                throw ValidationException::withMessages(['atendimento' => 'Ticket is no longer waiting in queue.']);
            }

            $now = now();
            $locked->update([
                'usuario_id' => $user->id,
                'local_id' => $local->id,
                'num_local' => $numLocal,
                'status' => Atendimento::STATUS_CHAMADO,
                'dt_cha' => $now,
                'tempo_espera' => $locked->dt_cheg ? max(0, (int) $locked->dt_cheg->diffInSeconds($now)) : 0,
            ]);

            return $locked;
        });

        $this->updatePrioritySwapCounter($atendimento->unidade, $user, $ticket);
        $this->panelService->pushCall($ticket);
        $this->webhookService->dispatch('ticket.called', ['id' => $ticket->id, 'senha' => $ticket->senha_formatada]);

        return $ticket->fresh(['servico.subServicos', 'prioridade', 'cliente', 'local']);
    }

    public function callAgain(Atendimento $atendimento): Atendimento
    {
        if ($atendimento->status !== Atendimento::STATUS_CHAMADO) {
            throw ValidationException::withMessages(['atendimento' => 'Only called tickets can be recalled.']);
        }

        $this->panelService->pushCall($atendimento);
        $this->webhookService->dispatch('ticket.called', ['id' => $atendimento->id, 'senha' => $atendimento->senha_formatada]);

        return $atendimento->fresh(['servico.subServicos', 'prioridade', 'cliente', 'local']);
    }

    public function start(Atendimento $atendimento): Atendimento
    {
        if ($atendimento->status !== Atendimento::STATUS_CHAMADO) {
            throw ValidationException::withMessages(['atendimento' => 'Ticket must be in called state to start.']);
        }

        $now = now();
        $atendimento->update([
            'status' => Atendimento::STATUS_INICIADO,
            'dt_ini' => $now,
            'tempo_deslocamento' => $atendimento->dt_cha ? max(0, (int) $atendimento->dt_cha->diffInSeconds($now)) : 0,
        ]);

        $this->panelService->bumpUnitStream($atendimento->unidade_id);
        $this->webhookService->dispatch('ticket.start', ['id' => $atendimento->id, 'senha' => $atendimento->senha_formatada]);

        return $atendimento->fresh(['servico.subServicos', 'prioridade', 'cliente', 'local']);
    }

    public function noShow(Atendimento $atendimento): Atendimento
    {
        if ($atendimento->status !== Atendimento::STATUS_CHAMADO) {
            throw ValidationException::withMessages(['atendimento' => 'Only called tickets can be marked as no-show.']);
        }

        $now = now();
        $atendimento->update([
            'status' => Atendimento::STATUS_NAO_COMPARECEU,
            'dt_fim' => $now,
            'tempo_deslocamento' => 0,
            'tempo_atendimento' => 0,
            'tempo_permanencia' => $atendimento->dt_cheg ? max(0, (int) $atendimento->dt_cheg->diffInSeconds($now)) : 0,
        ]);

        $this->panelService->bumpUnitStream($atendimento->unidade_id);
        $this->webhookService->dispatch('ticket.no_show', ['id' => $atendimento->id, 'senha' => $atendimento->senha_formatada]);

        return $atendimento;
    }

    public function finish(
        Atendimento $atendimento,
        array $servicoIds,
        string $resolucao = Atendimento::RESOLUCAO_RESOLVIDO,
        ?string $observacao = null,
        ?int $redirectServicoId = null,
        ?int $redirectUserId = null
    ): Atendimento {
        if ($atendimento->status !== Atendimento::STATUS_INICIADO) {
            throw ValidationException::withMessages(['atendimento' => 'Ticket must be in progress to finish.']);
        }

        if (empty($servicoIds)) {
            $servicoIds = [$atendimento->servico_id];
        }

        DB::transaction(function () use ($atendimento, $servicoIds, $resolucao, $observacao, $redirectServicoId, $redirectUserId) {
            $now = now();
            $atendimento->update([
                'status' => Atendimento::STATUS_ENCERRADO,
                'resolucao' => $resolucao,
                'observacao' => $observacao,
                'dt_fim' => $now,
                'tempo_atendimento' => $atendimento->dt_ini ? max(0, (int) $atendimento->dt_ini->diffInSeconds($now)) : 0,
                'tempo_permanencia' => $atendimento->dt_cheg ? max(0, (int) $atendimento->dt_cheg->diffInSeconds($now)) : 0,
            ]);

            AtendimentoCodificado::where('atendimento_id', $atendimento->id)->delete();
            foreach (array_unique($servicoIds) as $sid) {
                $srv = Servico::find($sid);
                if ($srv) {
                    AtendimentoCodificado::create([
                        'servico_id' => $srv->id,
                        'atendimento_id' => $atendimento->id,
                        'valor_peso' => $srv->peso ?? 1,
                    ]);
                }
            }

            if ($redirectServicoId) {
                $this->createRedirectedChild($atendimento, $redirectServicoId, $redirectUserId);
            }
        });

        $this->panelService->bumpUnitStream($atendimento->unidade_id);
        $this->webhookService->dispatch('ticket.finished', ['id' => $atendimento->id, 'senha' => $atendimento->senha_formatada, 'resolucao' => $resolucao]);

        return $atendimento->fresh(['servico', 'prioridade', 'cliente', 'codificados.servico']);
    }

    public function redirect(Atendimento $atendimento, int $newServicoId, ?int $newUserId = null): Atendimento
    {
        if (!in_array($atendimento->status, [Atendimento::STATUS_INICIADO, Atendimento::STATUS_ENCERRADO], true)) {
            throw ValidationException::withMessages(['atendimento' => 'Only in-progress or finished tickets can be redirected.']);
        }

        $child = DB::transaction(function () use ($atendimento, $newServicoId, $newUserId) {
            $now = now();
            if ($atendimento->status === Atendimento::STATUS_INICIADO) {
                $atendimento->update([
                    'status' => Atendimento::STATUS_ERRO_TRIAGEM,
                    'dt_fim' => $now,
                    'tempo_atendimento' => $atendimento->dt_ini ? max(0, (int) $atendimento->dt_ini->diffInSeconds($now)) : 0,
                    'tempo_permanencia' => $atendimento->dt_cheg ? max(0, (int) $atendimento->dt_cheg->diffInSeconds($now)) : 0,
                ]);
            }

            return $this->createRedirectedChild($atendimento, $newServicoId, $newUserId);
        });

        $this->panelService->bumpUnitStream($atendimento->unidade_id);
        $this->webhookService->dispatch('ticket.redirected', ['id' => $atendimento->id, 'child_id' => $child->id, 'senha' => $child->senha_formatada]);

        return $child;
    }

    public function transfer(Atendimento $atendimento, int $newServicoId, int $newPrioridadeId): Atendimento
    {
        if ($atendimento->dt_fim !== null) {
            throw ValidationException::withMessages(['atendimento' => 'Cannot transfer a closed ticket.']);
        }

        $su = ServicoUnidade::where('unidade_id', $atendimento->unidade_id)
            ->where('servico_id', $newServicoId)
            ->where('ativo', true)
            ->first();

        if (!$su) {
            throw ValidationException::withMessages(['servico_id' => 'Target service is not active in this unit.']);
        }

        $prio = Prioridade::findOrFail($newPrioridadeId);

        $atendimento->update([
            'servico_id' => $newServicoId,
            'prioridade_id' => $prio->id,
        ]);

        $this->panelService->bumpUnitStream($atendimento->unidade_id);
        $this->webhookService->dispatch('ticket.transferred', ['id' => $atendimento->id, 'senha' => $atendimento->senha_formatada]);

        return $atendimento->fresh(['servico', 'prioridade', 'cliente']);
    }

    public function cancel(Atendimento $atendimento): Atendimento
    {
        if ($atendimento->dt_fim !== null) {
            throw ValidationException::withMessages(['atendimento' => 'Cannot cancel a closed ticket.']);
        }

        $now = now();
        $atendimento->update([
            'status' => Atendimento::STATUS_CANCELADA,
            'dt_fim' => $now,
            'tempo_permanencia' => $atendimento->dt_cheg ? max(0, (int) $atendimento->dt_cheg->diffInSeconds($now)) : 0,
        ]);

        $this->panelService->bumpUnitStream($atendimento->unidade_id);
        $this->webhookService->dispatch('ticket.canceled', ['id' => $atendimento->id, 'senha' => $atendimento->senha_formatada]);

        return $atendimento;
    }

    public function reactivate(Atendimento $atendimento): Atendimento
    {
        if (!in_array($atendimento->status, [Atendimento::STATUS_CANCELADA, Atendimento::STATUS_NAO_COMPARECEU], true)) {
            throw ValidationException::withMessages(['atendimento' => 'Only canceled or no-show tickets can be reactivated.']);
        }

        $atendimento->update([
            'status' => Atendimento::STATUS_EMITIDA,
            'usuario_id' => null,
            'local_id' => null,
            'num_local' => null,
            'dt_cha' => null,
            'dt_ini' => null,
            'dt_fim' => null,
            'tempo_espera' => null,
            'tempo_deslocamento' => null,
            'tempo_atendimento' => null,
            'tempo_permanencia' => null,
        ]);

        $this->panelService->bumpUnitStream($atendimento->unidade_id);
        $this->webhookService->dispatch('ticket.reactive', ['id' => $atendimento->id, 'senha' => $atendimento->senha_formatada]);

        return $atendimento;
    }

    public function archiveAll(Unidade $unidade): int
    {
        $archived = DB::transaction(function () use ($unidade) {
            $tickets = Atendimento::with('codificados')->where('unidade_id', $unidade->id)->get();
            $count = 0;

            foreach ($tickets as $t) {
                HistoricoAtendimento::updateOrCreate(
                    ['id' => $t->id],
                    [
                        'unidade_id' => $t->unidade_id,
                        'servico_id' => $t->servico_id,
                        'prioridade_id' => $t->prioridade_id,
                        'usuario_id' => $t->usuario_id,
                        'usuario_tri_id' => $t->usuario_tri_id,
                        'cliente_id' => $t->cliente_id,
                        'local_id' => $t->local_id,
                        'pai_id' => $t->pai_id,
                        'num_local' => $t->num_local,
                        'senha_sigla' => $t->senha_sigla,
                        'senha_numero' => $t->senha_numero,
                        'dt_age' => $t->dt_age,
                        'dt_cheg' => $t->dt_cheg,
                        'dt_cha' => $t->dt_cha,
                        'dt_ini' => $t->dt_ini,
                        'dt_fim' => $t->dt_fim,
                        'tempo_espera' => $t->tempo_espera,
                        'tempo_deslocamento' => $t->tempo_deslocamento,
                        'tempo_atendimento' => $t->tempo_atendimento,
                        'tempo_permanencia' => $t->tempo_permanencia,
                        'status' => $t->status,
                        'resolucao' => $t->resolucao,
                        'observacao' => $t->observacao,
                        'created_at' => $t->created_at,
                        'updated_at' => $t->updated_at,
                    ]
                );

                foreach ($t->codificados as $cod) {
                    DB::table('historico_atendimentos_codificados')->updateOrInsert(
                        ['servico_id' => $cod->servico_id, 'atendimento_id' => $t->id],
                        ['valor_peso' => $cod->valor_peso]
                    );
                }
                $count++;
            }

            Atendimento::where('unidade_id', $unidade->id)->delete();
            PainelSenha::where('unidade_id', $unidade->id)->delete();

            // Reset counters to numero_inicial
            $sus = ServicoUnidade::where('unidade_id', $unidade->id)->get();
            foreach ($sus as $su) {
                Contador::where('unidade_id', $unidade->id)
                    ->where('servico_id', $su->servico_id)
                    ->update(['numero' => $su->numero_inicial]);
            }

            return $count;
        });

        $this->panelService->bumpUnitStream($unidade->id);

        return $archived;
    }

    private function createRedirectedChild(Atendimento $parent, int $newServicoId, ?int $newUserId = null): Atendimento
    {
        $su = ServicoUnidade::where('unidade_id', $parent->unidade_id)
            ->where('servico_id', $newServicoId)
            ->where('ativo', true)
            ->first();

        if (!$su) {
            throw ValidationException::withMessages(['servico_id' => 'Target redirect service is not active in this unit.']);
        }

        return Atendimento::create([
            'unidade_id' => $parent->unidade_id,
            'servico_id' => $newServicoId,
            'prioridade_id' => $parent->prioridade_id,
            'usuario_id' => $newUserId,
            'usuario_tri_id' => $parent->usuario_tri_id,
            'cliente_id' => $parent->cliente_id,
            'pai_id' => $parent->id,
            'senha_sigla' => $parent->senha_sigla,
            'senha_numero' => $parent->senha_numero,
            'dt_age' => $parent->dt_age,
            'dt_cheg' => now(),
            'status' => Atendimento::STATUS_EMITIDA,
        ]);
    }

    private function updatePrioritySwapCounter(Unidade $unidade, User $user, Atendimento $ticket): void
    {
        $swapMethod = Metadata::getVal('global', 0, 'behavior', 'prioritySwapMethod', 'unity');
        $entityType = $swapMethod === 'user' ? 'user' : 'unit';
        $entityId = $swapMethod === 'user' ? $user->id : $unidade->id;

        if (($ticket->prioridade?->peso ?? 0) > 0) {
            $count = (int) Metadata::getVal($entityType, $entityId, 'behavior', 'priority_count', 0);
            Metadata::setVal($entityType, $entityId, 'behavior', 'priority_count', $count + 1);
        } else {
            Metadata::setVal($entityType, $entityId, 'behavior', 'priority_count', 0);
        }
    }
}
