<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Agendamento;
use App\Models\Atendimento;
use App\Models\Cliente;
use App\Models\Prioridade;
use App\Models\Servico;
use App\Models\ServicoUnidade;
use App\Services\PanelService;
use App\Services\TicketService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TriageController extends Controller
{
    use ResolvesCurrentUnit;

    public function __construct(
        private TicketService $ticketService,
        private PanelService $panelService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['message' => 'No active unit selected.'], 400);
        }

        $services = ServicoUnidade::with(['servico', 'departamento'])
            ->where('unidade_id', $unit->id)
            ->where('ativo', true)
            ->orderByDesc('peso')
            ->get()
            ->map(function (ServicoUnidade $su) use ($unit) {
                $waiting = Atendimento::where('unidade_id', $unit->id)
                    ->where('servico_id', $su->servico_id)
                    ->where('status', Atendimento::STATUS_EMITIDA)
                    ->count();
                $total = Atendimento::where('unidade_id', $unit->id)
                    ->where('servico_id', $su->servico_id)
                    ->count();

                return [
                    'servico_id' => $su->servico_id,
                    'nome' => $su->servico?->nome,
                    'descricao' => $su->servico?->descricao,
                    'departamento' => $su->departamento?->nome,
                    'sigla' => $su->sigla,
                    'tipo' => $su->tipo,
                    'peso' => $su->peso,
                    'maximo' => $su->maximo,
                    'mensagem' => $su->mensagem,
                    'waiting_count' => $waiting,
                    'total_count' => $total,
                ];
            });

        $priorities = Prioridade::where('ativo', true)->orderBy('peso')->get();

        return response()->json([
            'unit' => $unit,
            'services' => $services,
            'priorities' => $priorities,
            'version' => $this->panelService->getUnitStreamVersion($unit->id),
        ]);
    }

    public function issue(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['message' => 'No active unit selected.'], 400);
        }

        $data = $request->validate([
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'prioridade_id' => ['required', 'integer', 'exists:prioridades,id'],
            'cliente_id' => ['nullable', 'integer', 'exists:clientes,id'],
            'cliente' => ['nullable', 'array'],
            'cliente.nome' => ['required_with:cliente', 'string', 'max:100'],
            'cliente.documento' => ['required_with:cliente', 'string', 'max:30'],
            'cliente.email' => ['nullable', 'email', 'max:120'],
            'cliente.telefone' => ['nullable', 'string', 'max:25'],
        ]);

        $servico = Servico::findOrFail($data['servico_id']);
        $prioridade = Prioridade::findOrFail($data['prioridade_id']);

        $cliente = null;
        if (!empty($data['cliente_id'])) {
            $cliente = Cliente::find($data['cliente_id']);
        } elseif (!empty($data['cliente']['documento'])) {
            $cliente = Cliente::updateOrCreate(
                ['documento' => $data['cliente']['documento']],
                [
                    'nome' => $data['cliente']['nome'],
                    'email' => $data['cliente']['email'] ?? null,
                    'telefone' => $data['cliente']['telefone'] ?? null,
                ]
            );
        }

        $ticket = $this->ticketService->issueTicket($unit, $servico, $prioridade, $request->user(), $cliente);

        return response()->json([
            'ticket' => $ticket,
            'print_config' => [
                'cabecalho' => $unit->impressao_cabecalho,
                'rodape' => $unit->impressao_rodape,
                'exibir_data' => $unit->impressao_exibir_data,
                'exibir_prioridade' => $unit->impressao_exibir_prioridade,
                'exibir_nome_unidade' => $unit->impressao_exibir_nome_unidade,
                'exibir_nome_servico' => $unit->impressao_exibir_nome_servico,
                'exibir_mensagem_servico' => $unit->impressao_exibir_mensagem_servico,
                'mensagem_servico' => ServicoUnidade::where('unidade_id', $unit->id)->where('servico_id', $servico->id)->value('mensagem'),
            ],
        ], 201);
    }

    public function confirmAppointment(Request $request, Agendamento $agendamento): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit || $agendamento->unidade_id !== $unit->id) {
            return response()->json(['message' => 'Appointment not found in current unit.'], 404);
        }

        $prioridadeId = $request->integer('prioridade_id')
            ?: Prioridade::where('ativo', true)->orderBy('peso')->value('id');

        $prioridade = Prioridade::findOrFail($prioridadeId);
        $ticket = $this->ticketService->issueTicket(
            $unit,
            $agendamento->servico,
            $prioridade,
            $request->user(),
            $agendamento->cliente,
            $agendamento
        );

        return response()->json(['ticket' => $ticket], 201);
    }

    public function appointments(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['appointments' => []]);
        }

        $q = Agendamento::with(['cliente', 'servico'])
            ->where('unidade_id', $unit->id)
            ->where('situacao', Agendamento::SITUACAO_AGENDADO)
            ->whereDate('data', now()->toDateString())
            ->orderBy('hora');

        if ($request->filled('servico_id')) {
            $q->where('servico_id', $request->integer('servico_id'));
        }

        return response()->json(['appointments' => $q->get()]);
    }

    public function searchCustomers(Request $request): JsonResponse
    {
        $term = trim((string) $request->query('q', ''));
        if ($term === '') {
            return response()->json(['customers' => []]);
        }

        $customers = Cliente::where('documento', 'ilike', "%{$term}%")
            ->orWhere('nome', 'ilike', "%{$term}%")
            ->limit(15)
            ->get();

        return response()->json(['customers' => $customers]);
    }

    public function searchTickets(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['tickets' => []]);
        }

        $term = strtoupper(trim((string) $request->query('q', '')));
        $tickets = Atendimento::with(['servico', 'prioridade', 'cliente', 'usuario'])
            ->where('unidade_id', $unit->id)
            ->when($term !== '', function ($q) use ($term) {
                $q->where(function ($sub) use ($term) {
                    $sub->whereRaw("UPPER(CONCAT(senha_sigla, LPAD(senha_numero::text, 3, '0'))) LIKE ?", ["%{$term}%"])
                        ->orWhereHas('cliente', fn ($c) => $c->where('nome', 'ilike', "%{$term}%")->orWhere('documento', 'ilike', "%{$term}%"));
                });
            })
            ->orderByDesc('id')
            ->limit(25)
            ->get();

        return response()->json(['tickets' => $tickets]);
    }
}
