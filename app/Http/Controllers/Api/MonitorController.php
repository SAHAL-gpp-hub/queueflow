<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Atendimento;
use App\Models\Prioridade;
use App\Models\ServicoUnidade;
use App\Services\AttendanceService;
use App\Services\PanelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonitorController extends Controller
{
    use ResolvesCurrentUnit;

    public function __construct(
        private AttendanceService $attendanceService,
        private PanelService $panelService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['message' => 'No active unit selected.'], 400);
        }

        $services = ServicoUnidade::with('servico')
            ->where('unidade_id', $unit->id)
            ->where('ativo', true)
            ->get()
            ->map(function (ServicoUnidade $su) use ($unit) {
                $waiting = Atendimento::with(['prioridade', 'cliente'])
                    ->where('unidade_id', $unit->id)
                    ->where('servico_id', $su->servico_id)
                    ->where('status', Atendimento::STATUS_EMITIDA)
                    ->orderBy('dt_cheg')
                    ->get();

                return [
                    'servico_id' => $su->servico_id,
                    'nome' => $su->servico?->nome,
                    'sigla' => $su->sigla,
                    'waiting_count' => $waiting->count(),
                    'tickets' => $waiting,
                ];
            });

        $active = Atendimento::with(['servico', 'prioridade', 'usuario', 'local', 'cliente'])
            ->where('unidade_id', $unit->id)
            ->whereIn('status', [Atendimento::STATUS_CHAMADO, Atendimento::STATUS_INICIADO])
            ->orderByDesc('dt_cha')
            ->get();

        return response()->json([
            'unit' => $unit,
            'services' => $services,
            'active_attendances' => $active,
            'priorities' => Prioridade::where('ativo', true)->orderBy('peso')->get(),
            'server_time' => now()->toIso8601String(),
            'version' => $this->panelService->getUnitStreamVersion($unit->id),
        ]);
    }

    public function search(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $term = strtoupper(trim((string) $request->query('q', '')));
        $status = $request->query('status');

        $tickets = Atendimento::with(['servico', 'prioridade', 'usuario', 'local', 'cliente'])
            ->where('unidade_id', $unit->id)
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw("UPPER(CONCAT(senha_sigla, LPAD(senha_numero::text, 3, '0'))) LIKE ?", ["%{$term}%"])
                        ->orWhereHas('cliente', fn ($c) => $c->where('nome', 'ilike', "%{$term}%")->orWhere('documento', 'ilike', "%{$term}%"));
                });
            })
            ->orderByDesc('id')
            ->limit(50)
            ->get();

        return response()->json(['tickets' => $tickets]);
    }

    public function transfer(Request $request, Atendimento $atendimento): JsonResponse
    {
        $data = $request->validate([
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'prioridade_id' => ['required', 'integer', 'exists:prioridades,id'],
        ]);

        return response()->json([
            'ticket' => $this->attendanceService->transfer($atendimento, $data['servico_id'], $data['prioridade_id']),
        ]);
    }

    public function cancel(Atendimento $atendimento): JsonResponse
    {
        return response()->json(['ticket' => $this->attendanceService->cancel($atendimento)]);
    }

    public function reactivate(Atendimento $atendimento): JsonResponse
    {
        return response()->json(['ticket' => $this->attendanceService->reactivate($atendimento)]);
    }
}
