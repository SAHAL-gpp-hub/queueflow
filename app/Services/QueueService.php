<?php

namespace App\Services;

use App\Models\Atendimento;
use App\Models\Metadata;
use App\Models\ServicoUnidade;
use App\Models\ServicoUsuario;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Support\Collection;

class QueueService
{
    /**
     * Returns ordered waiting tickets ('emitida') for a given attendant in a unit.
     */
    public function getQueueForAttendant(
        Unidade $unidade,
        User $user,
        string $tipoFila = 'todos',
        ?int $servicoId = null
    ): Collection {
        $assignedServiceIds = ServicoUsuario::where('unidade_id', $unidade->id)
            ->where('user_id', $user->id)
            ->pluck('servico_id')
            ->toArray();

        if (empty($assignedServiceIds)) {
            return collect();
        }

        if ($servicoId !== null) {
            if (!in_array($servicoId, $assignedServiceIds, true)) {
                return collect();
            }
            $assignedServiceIds = [$servicoId];
        }

        $query = Atendimento::with(['servico', 'prioridade', 'cliente'])
            ->where('unidade_id', $unidade->id)
            ->where('status', Atendimento::STATUS_EMITIDA)
            ->whereIn('servico_id', $assignedServiceIds)
            ->where(function ($q) use ($user) {
                $q->whereNull('usuario_id')->orWhere('usuario_id', $user->id);
            });

        if ($tipoFila === 'normal') {
            $query->whereHas('prioridade', fn ($q) => $q->where('peso', 0));
        } elseif ($tipoFila === 'prioridade') {
            $query->whereHas('prioridade', fn ($q) => $q->where('peso', '>', 0));
        } elseif ($tipoFila === 'agendamento') {
            $query->whereNotNull('dt_age');
        }

        $tickets = $query->get();
        if ($tickets->isEmpty()) {
            return $tickets;
        }

        // Load weights maps
        $suWeights = ServicoUnidade::where('unidade_id', $unidade->id)
            ->pluck('peso', 'servico_id')
            ->toArray();

        $userWeights = ServicoUsuario::where('unidade_id', $unidade->id)
            ->where('user_id', $user->id)
            ->pluck('peso', 'servico_id')
            ->toArray();

        // Check Priority Swap rule
        $prioritySwap = (bool) Metadata::getVal('global', 0, 'behavior', 'prioritySwap', true);
        $swapMethod = Metadata::getVal('global', 0, 'behavior', 'prioritySwapMethod', 'unity');
        $swapCountLimit = (int) Metadata::getVal('global', 0, 'behavior', 'prioritySwapCount', 2);

        $skipPriorityOrdering = false;
        if ($prioritySwap && $swapCountLimit > 0) {
            $currentCount = $swapMethod === 'user'
                ? (int) Metadata::getVal('user', $user->id, 'behavior', 'priority_count', 0)
                : (int) Metadata::getVal('unit', $unidade->id, 'behavior', 'priority_count', 0);

            if ($currentCount >= $swapCountLimit) {
                // Only swap if there is at least one normal ticket waiting
                $hasNormal = $tickets->contains(fn (Atendimento $t) => ($t->prioridade?->peso ?? 0) === 0);
                if ($hasNormal) {
                    $skipPriorityOrdering = true;
                }
            }
        }

        $orderingRules = Metadata::getVal('global', 0, 'queue', 'ordering', [
            ['field' => 'dataAgendamento', 'order' => 'ASC'],
            ['field' => 'servicoUsuario', 'order' => 'ASC'],
            ['field' => 'prioridade', 'order' => 'DESC'],
            ['field' => 'servicoUnidade', 'order' => 'DESC'],
            ['field' => 'dataChegada', 'order' => 'ASC'],
        ]);

        $nowTs = now()->timestamp;

        return $tickets->sort(function (Atendimento $a, Atendimento $b) use ($orderingRules, $suWeights, $userWeights, $skipPriorityOrdering, $nowTs) {
            // Direct-to-attendant tickets always come first
            $aDirect = $a->usuario_id !== null ? 0 : 1;
            $bDirect = $b->usuario_id !== null ? 0 : 1;
            if ($aDirect !== $bDirect) {
                return $aDirect <=> $bDirect;
            }

            foreach ($orderingRules as $rule) {
                $field = $rule['field'] ?? '';
                $dir = strtoupper($rule['order'] ?? 'ASC') === 'DESC' ? -1 : 1;

                if ($skipPriorityOrdering && in_array($field, ['prioridade', 'balanceamento'], true)) {
                    // Put normal tickets ahead when priority swap triggers
                    $aIsNormal = ($a->prioridade?->peso ?? 0) === 0 ? 0 : 1;
                    $bIsNormal = ($b->prioridade?->peso ?? 0) === 0 ? 0 : 1;
                    if ($aIsNormal !== $bIsNormal) {
                        return $aIsNormal <=> $bIsNormal;
                    }
                    continue;
                }

                $cmp = match ($field) {
                    'dataAgendamento' => ($a->dt_age?->timestamp ?? PHP_INT_MAX) <=> ($b->dt_age?->timestamp ?? PHP_INT_MAX),
                    'servicoUsuario' => ($userWeights[$a->servico_id] ?? 1) <=> ($userWeights[$b->servico_id] ?? 1),
                    'prioridade' => ($a->prioridade?->peso ?? 0) <=> ($b->prioridade?->peso ?? 0),
                    'servicoUnidade' => ($suWeights[$a->servico_id] ?? 1) <=> ($suWeights[$b->servico_id] ?? 1),
                    'servico' => ($a->servico?->peso ?? 1) <=> ($b->servico?->peso ?? 1),
                    'dataChegada' => ($a->dt_cheg?->timestamp ?? 0) <=> ($b->dt_cheg?->timestamp ?? 0),
                    'balanceamento' => (($nowTs - ($a->dt_cheg?->timestamp ?? $nowTs)) * (($a->prioridade?->peso ?? 0) + 1))
                        <=> (($nowTs - ($b->dt_cheg?->timestamp ?? $nowTs)) * (($b->prioridade?->peso ?? 0) + 1)),
                    default => 0,
                };

                if ($cmp !== 0) {
                    return $cmp * $dir;
                }
            }

            return $a->id <=> $b->id;
        })->values();
    }
}
