<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Atendimento;
use App\Models\Contador;
use App\Models\Departamento;
use App\Models\Lotacao;
use App\Models\PainelSenha;
use App\Models\Servico;
use App\Models\ServicoUnidade;
use App\Models\ServicoUsuario;
use App\Services\AttendanceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class UnitSettingsController extends Controller
{
    use ResolvesCurrentUnit;

    public function __construct(private AttendanceService $attendanceService) {}

    public function index(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['message' => 'No active unit selected.'], 400);
        }

        $attached = ServicoUnidade::with(['servico', 'departamento'])
            ->where('unidade_id', $unit->id)
            ->get()
            ->map(function (ServicoUnidade $su) use ($unit) {
                $contador = Contador::where('unidade_id', $unit->id)
                    ->where('servico_id', $su->servico_id)
                    ->value('numero');

                return [
                    'servico_id' => $su->servico_id,
                    'servico_nome' => $su->servico?->nome,
                    'departamento_id' => $su->departamento_id,
                    'departamento_nome' => $su->departamento?->nome,
                    'sigla' => $su->sigla,
                    'ativo' => $su->ativo,
                    'peso' => $su->peso,
                    'tipo' => $su->tipo,
                    'numero_inicial' => $su->numero_inicial,
                    'numero_final' => $su->numero_final,
                    'incremento' => $su->incremento,
                    'maximo' => $su->maximo,
                    'mensagem' => $su->mensagem,
                    'contador' => $contador ?? $su->numero_inicial,
                ];
            });

        $attachedIds = $attached->pluck('servico_id')->toArray();
        $availableServices = Servico::whereNull('macro_id')
            ->where('ativo', true)
            ->whereNotIn('id', $attachedIds)
            ->orderBy('nome')
            ->get();

        $staff = Lotacao::with(['user', 'perfil'])
            ->where('unidade_id', $unit->id)
            ->get()
            ->map(function (Lotacao $l) use ($unit) {
                $userServices = ServicoUsuario::with('servico')
                    ->where('unidade_id', $unit->id)
                    ->where('user_id', $l->user_id)
                    ->get();

                return [
                    'user_id' => $l->user_id,
                    'name' => $l->user?->full_name,
                    'login' => $l->user?->login,
                    'perfil' => $l->perfil?->nome,
                    'services' => $userServices->map(fn ($su) => [
                        'servico_id' => $su->servico_id,
                        'servico_nome' => $su->servico?->nome,
                        'peso' => $su->peso,
                    ]),
                ];
            });

        return response()->json([
            'unit' => $unit,
            'attached_services' => $attached,
            'available_services' => $availableServices,
            'departments' => Departamento::where('ativo', true)->orderBy('nome')->get(),
            'staff' => $staff,
        ]);
    }

    public function attachService(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $data = $request->validate([
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'sigla' => ['required', 'string', 'max:3'],
            'departamento_id' => ['nullable', 'integer', 'exists:departamentos,id'],
            'peso' => ['integer', 'min:1'],
            'tipo' => ['integer', 'in:1,2,3'],
            'numero_inicial' => ['integer', 'min:1'],
            'numero_final' => ['nullable', 'integer', 'min:1'],
            'incremento' => ['integer', 'min:1'],
            'maximo' => ['nullable', 'integer', 'min:1'],
            'mensagem' => ['nullable', 'string', 'max:255'],
        ]);

        ServicoUnidade::updateOrCreate(
            ['unidade_id' => $unit->id, 'servico_id' => $data['servico_id']],
            [
                'departamento_id' => $data['departamento_id'] ?? null,
                'sigla' => strtoupper($data['sigla']),
                'ativo' => true,
                'peso' => $data['peso'] ?? 1,
                'tipo' => $data['tipo'] ?? 1,
                'numero_inicial' => $data['numero_inicial'] ?? 1,
                'numero_final' => $data['numero_final'] ?? null,
                'incremento' => $data['incremento'] ?? 1,
                'maximo' => $data['maximo'] ?? null,
                'mensagem' => $data['mensagem'] ?? null,
            ]
        );

        Contador::firstOrCreate(
            ['unidade_id' => $unit->id, 'servico_id' => $data['servico_id']],
            ['numero' => $data['numero_inicial'] ?? 1]
        );

        return response()->json(['message' => 'Service attached.'], 201);
    }

    public function updateService(Request $request, Servico $servico): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $data = $request->validate([
            'sigla' => ['required', 'string', 'max:3'],
            'departamento_id' => ['nullable', 'integer', 'exists:departamentos,id'],
            'ativo' => ['boolean'],
            'peso' => ['integer', 'min:1'],
            'tipo' => ['integer', 'in:1,2,3'],
            'numero_inicial' => ['integer', 'min:1'],
            'numero_final' => ['nullable', 'integer', 'min:1'],
            'incremento' => ['integer', 'min:1'],
            'maximo' => ['nullable', 'integer', 'min:1'],
            'mensagem' => ['nullable', 'string', 'max:255'],
        ]);

        ServicoUnidade::where('unidade_id', $unit->id)
            ->where('servico_id', $servico->id)
            ->update([
                'departamento_id' => $data['departamento_id'] ?? null,
                'sigla' => strtoupper($data['sigla']),
                'ativo' => $data['ativo'] ?? true,
                'peso' => $data['peso'] ?? 1,
                'tipo' => $data['tipo'] ?? 1,
                'numero_inicial' => $data['numero_inicial'] ?? 1,
                'numero_final' => $data['numero_final'] ?? null,
                'incremento' => $data['incremento'] ?? 1,
                'maximo' => $data['maximo'] ?? null,
                'mensagem' => $data['mensagem'] ?? null,
            ]);

        return response()->json(['message' => 'Service updated.']);
    }

    public function detachService(Request $request, Servico $servico): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        ServicoUnidade::where('unidade_id', $unit->id)->where('servico_id', $servico->id)->delete();
        Contador::where('unidade_id', $unit->id)->where('servico_id', $servico->id)->delete();
        ServicoUsuario::where('unidade_id', $unit->id)->where('servico_id', $servico->id)->delete();

        return response()->json(['message' => 'Service detached.']);
    }

    public function updatePrint(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $data = $request->validate([
            'impressao_cabecalho' => ['required', 'string', 'max:150'],
            'impressao_rodape' => ['required', 'string', 'max:150'],
            'impressao_exibir_data' => ['boolean'],
            'impressao_exibir_prioridade' => ['boolean'],
            'impressao_exibir_nome_unidade' => ['boolean'],
            'impressao_exibir_nome_servico' => ['boolean'],
            'impressao_exibir_mensagem_servico' => ['boolean'],
        ]);

        $unit->update($data);
        return response()->json(['unit' => $unit->fresh()]);
    }

    public function resetCounter(Request $request, Servico $servico): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $su = ServicoUnidade::where('unidade_id', $unit->id)->where('servico_id', $servico->id)->firstOrFail();

        Contador::where('unidade_id', $unit->id)
            ->where('servico_id', $servico->id)
            ->update(['numero' => $su->numero_inicial]);

        return response()->json(['message' => 'Counter reset.', 'numero' => $su->numero_inicial]);
    }

    public function archiveAttendances(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $count = $this->attendanceService->archiveAll($unit);

        return response()->json(['message' => "Archived {$count} attendances and reset counters."]);
    }

    public function clearAttendances(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        Atendimento::where('unidade_id', $unit->id)->delete();
        PainelSenha::where('unidade_id', $unit->id)->delete();

        return response()->json(['message' => 'Active attendances cleared.']);
    }

    public function toggleUserService(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'enabled' => ['required', 'boolean'],
            'peso' => ['nullable', 'integer', 'min:1'],
        ]);

        if ($data['enabled']) {
            ServicoUsuario::updateOrCreate(
                ['unidade_id' => $unit->id, 'user_id' => $data['user_id'], 'servico_id' => $data['servico_id']],
                ['peso' => $data['peso'] ?? 1]
            );
        } else {
            ServicoUsuario::where('unidade_id', $unit->id)
                ->where('user_id', $data['user_id'])
                ->where('servico_id', $data['servico_id'])
                ->delete();
        }

        return response()->json(['message' => 'Staff service updated.']);
    }
}
