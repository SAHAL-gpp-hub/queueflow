<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Cliente;
use App\Models\ServicoUnidade;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SchedulingController extends Controller
{
    use ResolvesCurrentUnit;

    public function index(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['appointments' => []]);
        }

        $situacao = $request->query('situacao');
        $q = trim((string) $request->query('q', ''));

        $appointments = Agendamento::with(['cliente', 'servico'])
            ->where('unidade_id', $unit->id)
            ->when($situacao, fn ($query) => $query->where('situacao', $situacao))
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('cliente', fn ($c) => $c->where('nome', 'ilike', "%{$q}%")->orWhere('documento', 'ilike', "%{$q}%"));
            })
            ->orderByDesc('data')
            ->orderBy('hora')
            ->paginate(20);

        $unitServices = ServicoUnidade::with('servico')
            ->where('unidade_id', $unit->id)
            ->where('ativo', true)
            ->get()
            ->pluck('servico')
            ->filter()
            ->values();

        return response()->json([
            'appointments' => $appointments,
            'unit_services' => $unitServices,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $data = $request->validate([
            'cliente_id' => ['required', 'integer', 'exists:clientes,id'],
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'data' => ['required', 'date'],
            'hora' => ['required', 'string'],
        ]);

        $appointment = Agendamento::create([
            'cliente_id' => $data['cliente_id'],
            'unidade_id' => $unit->id,
            'servico_id' => $data['servico_id'],
            'data' => $data['data'],
            'hora' => strlen($data['hora']) === 5 ? $data['hora'] . ':00' : $data['hora'],
            'situacao' => Agendamento::SITUACAO_AGENDADO,
        ]);

        return response()->json(['appointment' => $appointment->load(['cliente', 'servico'])], 201);
    }

    public function update(Request $request, Agendamento $agendamento): JsonResponse
    {
        if ($agendamento->situacao === Agendamento::SITUACAO_CONFIRMADO || $agendamento->oid) {
            return response()->json(['message' => 'Confirmed or external appointments cannot be edited.'], 422);
        }

        $data = $request->validate([
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'data' => ['required', 'date'],
            'hora' => ['required', 'string'],
            'situacao' => ['nullable', 'in:agendado,nao_compareceu'],
        ]);

        $agendamento->update([
            'servico_id' => $data['servico_id'],
            'data' => $data['data'],
            'hora' => strlen($data['hora']) === 5 ? $data['hora'] . ':00' : $data['hora'],
            'situacao' => $data['situacao'] ?? $agendamento->situacao,
        ]);

        return response()->json(['appointment' => $agendamento->load(['cliente', 'servico'])]);
    }

    public function destroy(Agendamento $agendamento): JsonResponse
    {
        if ($agendamento->situacao === Agendamento::SITUACAO_CONFIRMADO) {
            return response()->json(['message' => 'Confirmed appointments cannot be deleted.'], 422);
        }

        $agendamento->delete();
        return response()->json(['message' => 'Appointment deleted.']);
    }
}
