<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Painel;
use App\Models\ServicoUnidade;
use App\Services\PanelService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PanelController extends Controller
{
    use ResolvesCurrentUnit;

    public function __construct(private PanelService $panelService) {}

    public function index(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['panels' => []]);
        }

        $panels = Painel::with('servicos')
            ->where('unidade_id', $unit->id)
            ->orderBy('nome')
            ->get();

        $unitServices = ServicoUnidade::with('servico')
            ->where('unidade_id', $unit->id)
            ->where('ativo', true)
            ->get()
            ->pluck('servico')
            ->filter()
            ->values();

        return response()->json([
            'panels' => $panels,
            'unit_services' => $unitServices,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'servicos' => ['nullable', 'array'],
            'servicos.*' => ['integer', 'exists:servicos,id'],
            'cor_fundo_destaque' => ['nullable', 'string', 'max:20'],
            'cor_fundo_rodape' => ['nullable', 'string', 'max:20'],
            'cor_fundo_historico' => ['nullable', 'string', 'max:20'],
            'cor_fundo_relogio' => ['nullable', 'string', 'max:20'],
            'logo_url' => ['nullable', 'string', 'max:255'],
        ]);

        $panel = Painel::create([
            'nome' => $data['nome'],
            'unidade_id' => $unit->id,
            'cor_fundo_destaque' => $data['cor_fundo_destaque'] ?? '#1D4ED8',
            'cor_fundo_rodape' => $data['cor_fundo_rodape'] ?? '#1E3A8A',
            'cor_fundo_historico' => $data['cor_fundo_historico'] ?? '#FFFFFF',
            'cor_fundo_relogio' => $data['cor_fundo_relogio'] ?? '#EFF6FF',
            'logo_url' => $data['logo_url'] ?? null,
        ]);

        if (!empty($data['servicos'])) {
            $panel->servicos()->sync($data['servicos']);
        }

        return response()->json(['panel' => $panel->load('servicos')], 201);
    }

    public function update(Request $request, Painel $painel): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:255'],
            'servicos' => ['nullable', 'array'],
            'servicos.*' => ['integer', 'exists:servicos,id'],
            'cor_fundo_destaque' => ['nullable', 'string', 'max:20'],
            'cor_fundo_rodape' => ['nullable', 'string', 'max:20'],
            'cor_fundo_historico' => ['nullable', 'string', 'max:20'],
            'cor_fundo_relogio' => ['nullable', 'string', 'max:20'],
            'logo_url' => ['nullable', 'string', 'max:255'],
        ]);

        $painel->update([
            'nome' => $data['nome'],
            'cor_fundo_destaque' => $data['cor_fundo_destaque'] ?? $painel->cor_fundo_destaque,
            'cor_fundo_rodape' => $data['cor_fundo_rodape'] ?? $painel->cor_fundo_rodape,
            'cor_fundo_historico' => $data['cor_fundo_historico'] ?? $painel->cor_fundo_historico,
            'cor_fundo_relogio' => $data['cor_fundo_relogio'] ?? $painel->cor_fundo_relogio,
            'logo_url' => $data['logo_url'] ?? null,
        ]);

        $painel->servicos()->sync($data['servicos'] ?? []);

        return response()->json(['panel' => $painel->load('servicos')]);
    }

    public function destroy(Painel $painel): JsonResponse
    {
        $painel->delete();
        return response()->json(['message' => 'Panel deleted.']);
    }

    public function publicData(string $publicId): JsonResponse
    {
        $panel = Painel::with('unidade')->where('public_id', $publicId)->firstOrFail();

        return response()->json($this->panelService->getPanelData($panel));
    }
}
