<?php

namespace App\Services;

use App\Models\Agendamento;
use App\Models\Atendimento;
use App\Models\Cliente;
use App\Models\Contador;
use App\Models\Metadata;
use App\Models\Prioridade;
use App\Models\Servico;
use App\Models\ServicoUnidade;
use App\Models\Unidade;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TicketService
{
    public function __construct(
        private PanelService $panelService,
        private WebhookService $webhookService,
    ) {}

    public function issueTicket(
        Unidade $unidade,
        Servico $servico,
        Prioridade $prioridade,
        User $issuer,
        ?Cliente $cliente = null,
        ?Agendamento $agendamento = null,
    ): Atendimento {
        if (!$unidade->ativo) {
            throw ValidationException::withMessages(['unidade' => 'Selected unit is inactive.']);
        }
        if (!$servico->ativo) {
            throw ValidationException::withMessages(['servico' => 'Selected service is inactive.']);
        }
        if (!$prioridade->ativo) {
            throw ValidationException::withMessages(['prioridade' => 'Selected priority is inactive.']);
        }

        $su = ServicoUnidade::where('unidade_id', $unidade->id)
            ->where('servico_id', $servico->id)
            ->first();

        if (!$su || !$su->ativo) {
            throw ValidationException::withMessages(['servico' => 'Service is not enabled in this unit.']);
        }

        // Check tipo restriction (1=All, 2=Normal only, 3=Priority only)
        if ($su->tipo === ServicoUnidade::TIPO_NORMAL && $prioridade->peso > 0) {
            throw ValidationException::withMessages(['prioridade' => 'This service only accepts Normal tickets.']);
        }
        if ($su->tipo === ServicoUnidade::TIPO_PRIORIDADE && $prioridade->peso === 0) {
            throw ValidationException::withMessages(['prioridade' => 'This service only accepts Priority tickets.']);
        }

        // Check max concurrent/total active tickets
        if ($su->maximo !== null && $su->maximo > 0) {
            $activeCount = Atendimento::where('unidade_id', $unidade->id)
                ->where('servico_id', $servico->id)
                ->count();
            if ($activeCount >= $su->maximo) {
                throw ValidationException::withMessages(['servico' => 'Maximum ticket limit reached for this service.']);
            }
        }

        $dtAge = null;
        if ($agendamento) {
            if ($agendamento->situacao !== Agendamento::SITUACAO_AGENDADO) {
                throw ValidationException::withMessages(['agendamento' => 'Appointment is already confirmed or closed.']);
            }
            if ($agendamento->unidade_id !== $unidade->id || $agendamento->servico_id !== $servico->id) {
                throw ValidationException::withMessages(['agendamento' => 'Appointment does not match unit or service.']);
            }

            $delayMinutes = (int) Metadata::getVal('global', 0, 'behavior', 'appointmentConfirmationDelay', 60);
            $scheduledAt = Carbon::parse($agendamento->data->format('Y-m-d') . ' ' . $agendamento->hora);
            if ($scheduledAt->copy()->addMinutes($delayMinutes)->isPast()) {
                throw ValidationException::withMessages(['agendamento' => "Appointment confirmation window ({$delayMinutes} min) has expired."]);
            }

            $dtAge = $scheduledAt;
            $cliente = $cliente ?? $agendamento->cliente;
        }

        $ticket = DB::transaction(function () use ($unidade, $servico, $prioridade, $issuer, $cliente, $su, $agendamento, $dtAge) {
            // Lock counter row for update (PostgreSQL row lock)
            $contador = Contador::where('unidade_id', $unidade->id)
                ->where('servico_id', $servico->id)
                ->lockForUpdate()
                ->first();

            if (!$contador) {
                $contador = Contador::create([
                    'unidade_id' => $unidade->id,
                    'servico_id' => $servico->id,
                    'numero' => $su->numero_inicial,
                ]);
            }

            $currentNumber = $contador->numero ?? $su->numero_inicial;
            $nextNumber = $currentNumber + $su->incremento;
            if ($su->numero_final !== null && $nextNumber > $su->numero_final) {
                $nextNumber = $su->numero_inicial;
            }

            Contador::where('unidade_id', $unidade->id)
                ->where('servico_id', $servico->id)
                ->update(['numero' => $nextNumber]);

            if ($agendamento) {
                $agendamento->update([
                    'situacao' => Agendamento::SITUACAO_CONFIRMADO,
                    'data_confirmacao' => now(),
                ]);
            }

            return Atendimento::create([
                'unidade_id' => $unidade->id,
                'servico_id' => $servico->id,
                'prioridade_id' => $prioridade->id,
                'usuario_tri_id' => $issuer->id,
                'cliente_id' => $cliente?->id,
                'senha_sigla' => $su->sigla,
                'senha_numero' => $currentNumber,
                'dt_age' => $dtAge,
                'dt_cheg' => now(),
                'status' => Atendimento::STATUS_EMITIDA,
            ]);
        });

        $ticket->load(['unidade', 'servico', 'prioridade', 'cliente']);
        $this->panelService->bumpUnitStream($unidade->id);
        $this->webhookService->dispatch('ticket.created', [
            'id' => $ticket->id,
            'senha' => $ticket->senha_formatada,
            'unidade_id' => $ticket->unidade_id,
            'servico_id' => $ticket->servico_id,
            'prioridade' => $ticket->prioridade?->nome,
        ]);

        return $ticket;
    }
}
