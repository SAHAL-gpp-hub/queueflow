<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Atendimento;
use App\Models\Cliente;
use App\Models\Local;
use App\Models\Lotacao;
use App\Models\Metadata;
use App\Models\Servico;
use App\Models\ServicoUnidade;
use App\Models\ServicoUsuario;
use App\Services\AttendanceService;
use App\Services\PanelService;
use App\Services\QueueService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ResolvesCurrentUnit;

    public function __construct(
        private AttendanceService $attendanceService,
        private QueueService $queueService,
        private PanelService $panelService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $user = $request->user();

        if (!$unit) {
            return response()->json(['message' => 'No active unit selected.'], 400);
        }

        $localId = (int) Metadata::getVal('user', $user->id, 'atendimento', 'local', 0);
        $numLocal = (int) Metadata::getVal('user', $user->id, 'atendimento', 'num_local', 1);
        $tipo = (string) Metadata::getVal('user', $user->id, 'atendimento', 'tipo', 'todos');

        $local = $localId ? Local::find($localId) : Local::orderBy('id')->first();
        if ($local && !$localId) {
            Metadata::setVal('user', $user->id, 'atendimento', 'local', $local->id);
        }

        $tipoFiltro = $request->query('tipo', $tipo);
        $servicoId = $request->filled('servico_id') ? $request->integer('servico_id') : null;

        $queue = $this->queueService->getQueueForAttendant($unit, $user, $tipoFiltro, $servicoId);
        $current = $this->attendanceService->getCurrentAttendance($unit, $user);

        $userServices = ServicoUsuario::with('servico.subServicos')
            ->where('unidade_id', $unit->id)
            ->where('user_id', $user->id)
            ->get()
            ->pluck('servico')
            ->filter();

        $allUnitServices = ServicoUnidade::with('servico')
            ->where('unidade_id', $unit->id)
            ->where('ativo', true)
            ->get()
            ->pluck('servico')
            ->filter();

        $unitStaff = Lotacao::with('user')
            ->where('unidade_id', $unit->id)
            ->get()
            ->pluck('user')
            ->filter(fn ($u) => $u->ativo)
            ->values();

        return response()->json([
            'unit' => $unit,
            'locais' => Local::orderBy('nome')->get(),
            'current_local' => $local,
            'num_local' => $numLocal,
            'tipo_atendimento' => $tipo,
            'current' => $current,
            'queue' => $queue,
            'user_services' => $userServices->values(),
            'unit_services' => $allUnitServices->values(),
            'unit_staff' => $unitStaff,
            'behavior' => [
                'callTicketByService' => (bool) Metadata::getVal('global', 0, 'behavior', 'callTicketByService', true),
                'callTicketOutOfOrder' => (bool) Metadata::getVal('global', 0, 'behavior', 'callTicketOutOfOrder', true),
                'changeTicketType' => (bool) Metadata::getVal('global', 0, 'behavior', 'changeTicketType', true),
            ],
            'version' => $this->panelService->getUnitStreamVersion($unit->id),
        ]);
    }

    public function setLocal(Request $request): JsonResponse
    {
        $data = $request->validate([
            'local_id' => ['required', 'integer', 'exists:locais,id'],
            'num_local' => ['required', 'integer', 'min:1', 'max:999'],
            'tipo' => ['nullable', 'in:todos,normal,prioridade,agendamento'],
        ]);

        $user = $request->user();
        Metadata::setVal('user', $user->id, 'atendimento', 'local', $data['local_id']);
        Metadata::setVal('user', $user->id, 'atendimento', 'num_local', $data['num_local']);
        if (!empty($data['tipo'])) {
            Metadata::setVal('user', $user->id, 'atendimento', 'tipo', $data['tipo']);
        }

        return response()->json([
            'local' => Local::find($data['local_id']),
            'num_local' => $data['num_local'],
            'tipo' => $data['tipo'] ?? Metadata::getVal('user', $user->id, 'atendimento', 'tipo', 'todos'),
        ]);
    }

    public function callNext(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $user = $request->user();

        $localId = (int) Metadata::getVal('user', $user->id, 'atendimento', 'local', 0);
        $local = $localId ? Local::find($localId) : Local::orderBy('id')->firstOrFail();
        $numLocal = (int) Metadata::getVal('user', $user->id, 'atendimento', 'num_local', 1);
        $tipo = $request->input('tipo', Metadata::getVal('user', $user->id, 'atendimento', 'tipo', 'todos'));
        $servicoId = $request->filled('servico_id') ? $request->integer('servico_id') : null;

        $ticket = $this->attendanceService->callNext($unit, $user, $local, $numLocal, $tipo, $servicoId);

        if (!$ticket) {
            return response()->json(['message' => 'No tickets waiting in your queue.', 'ticket' => null]);
        }

        return response()->json(['ticket' => $ticket]);
    }

    public function callSpecific(Request $request, Atendimento $atendimento): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $user = $request->user();

        if ($atendimento->unidade_id !== $unit->id) {
            return response()->json(['message' => 'Ticket does not belong to current unit.'], 403);
        }

        $localId = (int) Metadata::getVal('user', $user->id, 'atendimento', 'local', 0);
        $local = $localId ? Local::find($localId) : Local::orderBy('id')->firstOrFail();
        $numLocal = (int) Metadata::getVal('user', $user->id, 'atendimento', 'num_local', 1);

        $ticket = $this->attendanceService->callSpecific($atendimento, $user, $local, $numLocal);

        return response()->json(['ticket' => $ticket]);
    }

    public function callAgain(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $current = $this->attendanceService->getCurrentAttendance($unit, $request->user());
        if (!$current) {
            return response()->json(['message' => 'No active ticket.'], 404);
        }

        return response()->json(['ticket' => $this->attendanceService->callAgain($current)]);
    }

    public function start(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $current = $this->attendanceService->getCurrentAttendance($unit, $request->user());
        if (!$current) {
            return response()->json(['message' => 'No active ticket.'], 404);
        }

        return response()->json(['ticket' => $this->attendanceService->start($current)]);
    }

    public function noShow(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $current = $this->attendanceService->getCurrentAttendance($unit, $request->user());
        if (!$current) {
            return response()->json(['message' => 'No active ticket.'], 404);
        }

        return response()->json(['ticket' => $this->attendanceService->noShow($current)]);
    }

    public function finish(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $current = $this->attendanceService->getCurrentAttendance($unit, $request->user());
        if (!$current) {
            return response()->json(['message' => 'No active ticket.'], 404);
        }

        $data = $request->validate([
            'servicos' => ['nullable', 'array'],
            'servicos.*' => ['integer', 'exists:servicos,id'],
            'resolucao' => ['required', 'in:resolvido,pendente'],
            'observacao' => ['nullable', 'string'],
            'redirect_servico_id' => ['nullable', 'integer', 'exists:servicos,id'],
            'redirect_user_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $ticket = $this->attendanceService->finish(
            $current,
            $data['servicos'] ?? [],
            $data['resolucao'],
            $data['observacao'] ?? null,
            $data['redirect_servico_id'] ?? null,
            $data['redirect_user_id'] ?? null
        );

        return response()->json(['ticket' => $ticket]);
    }

    public function redirectTicket(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        $current = $this->attendanceService->getCurrentAttendance($unit, $request->user());
        if (!$current) {
            return response()->json(['message' => 'No active ticket.'], 404);
        }

        $data = $request->validate([
            'servico_id' => ['required', 'integer', 'exists:servicos,id'],
            'usuario_id' => ['nullable', 'integer', 'exists:users,id'],
        ]);

        $child = $this->attendanceService->redirect($current, $data['servico_id'], $data['usuario_id'] ?? null);

        return response()->json(['ticket' => $child]);
    }

    public function updateCustomer(Request $request, Atendimento $atendimento): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'documento' => ['required', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:25'],
            'observacao' => ['nullable', 'string'],
        ]);

        if ($atendimento->cliente_id) {
            $atendimento->cliente->update($data);
            $cliente = $atendimento->cliente->fresh();
        } else {
            $cliente = Cliente::updateOrCreate(['documento' => $data['documento']], $data);
            $atendimento->update(['cliente_id' => $cliente->id]);
        }

        return response()->json(['cliente' => $cliente]);
    }
}
