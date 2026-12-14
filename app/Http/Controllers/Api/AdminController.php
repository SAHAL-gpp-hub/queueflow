<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Departamento;
use App\Models\Local;
use App\Models\Metadata;
use App\Models\Perfil;
use App\Models\Prioridade;
use App\Models\Servico;
use App\Models\Unidade;
use App\Models\Webhook;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function overview(): JsonResponse
    {
        return response()->json([
            'unidades' => Unidade::orderBy('nome')->get(),
            'servicos' => Servico::with('macro')->orderBy('nome')->get(),
            'departamentos' => Departamento::orderBy('nome')->get(),
            'locais' => Local::orderBy('nome')->get(),
            'prioridades' => Prioridade::orderBy('peso')->get(),
            'perfis' => Perfil::orderBy('nome')->get(),
            'all_modules' => Perfil::ALL_MODULES,
            'webhooks' => Webhook::orderBy('name')->get(),
            'webhook_events' => Webhook::EVENTS,
            'behavior' => [
                'prioritySwap' => (bool) Metadata::getVal('global', 0, 'behavior', 'prioritySwap', true),
                'prioritySwapMethod' => Metadata::getVal('global', 0, 'behavior', 'prioritySwapMethod', 'unity'),
                'prioritySwapCount' => (int) Metadata::getVal('global', 0, 'behavior', 'prioritySwapCount', 2),
                'callTicketByService' => (bool) Metadata::getVal('global', 0, 'behavior', 'callTicketByService', true),
                'callTicketOutOfOrder' => (bool) Metadata::getVal('global', 0, 'behavior', 'callTicketOutOfOrder', true),
                'changeTicketType' => (bool) Metadata::getVal('global', 0, 'behavior', 'changeTicketType', true),
                'appointmentConfirmationDelay' => (int) Metadata::getVal('global', 0, 'behavior', 'appointmentConfirmationDelay', 60),
            ],
            'queue_ordering' => Metadata::getVal('global', 0, 'queue', 'ordering', []),
        ]);
    }

    public function saveBehavior(Request $request): JsonResponse
    {
        $data = $request->validate([
            'prioritySwap' => ['boolean'],
            'prioritySwapMethod' => ['in:unity,user'],
            'prioritySwapCount' => ['integer', 'min:1', 'max:20'],
            'callTicketByService' => ['boolean'],
            'callTicketOutOfOrder' => ['boolean'],
            'changeTicketType' => ['boolean'],
            'appointmentConfirmationDelay' => ['integer', 'min:5', 'max:1440'],
            'queue_ordering' => ['nullable', 'array'],
        ]);

        foreach (['prioritySwap', 'prioritySwapMethod', 'prioritySwapCount', 'callTicketByService', 'callTicketOutOfOrder', 'changeTicketType', 'appointmentConfirmationDelay'] as $key) {
            if (array_key_exists($key, $data)) {
                Metadata::setVal('global', 0, 'behavior', $key, $data[$key]);
            }
        }

        if (isset($data['queue_ordering'])) {
            Metadata::setVal('global', 0, 'queue', 'ordering', $data['queue_ordering']);
        }

        return response()->json(['message' => 'Global settings saved.']);
    }

    public function saveUnit(Request $request, ?Unidade $unidade = null): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:50'],
            'descricao' => ['nullable', 'string', 'max:250'],
            'ativo' => ['boolean'],
            'timezone' => ['nullable', 'string', 'max:50'],
        ]);

        $unidade = $unidade ? tap($unidade)->update($data) : Unidade::create($data);
        return response()->json(['unidade' => $unidade]);
    }

    public function deleteUnit(Unidade $unidade): JsonResponse
    {
        $unidade->delete();
        return response()->json(['message' => 'Unit deleted.']);
    }

    public function saveService(Request $request, ?Servico $servico = null): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:50'],
            'descricao' => ['nullable', 'string', 'max:250'],
            'macro_id' => ['nullable', 'integer', 'exists:servicos,id'],
            'peso' => ['integer', 'min:1'],
            'ativo' => ['boolean'],
        ]);

        $servico = $servico ? tap($servico)->update($data) : Servico::create($data);
        return response()->json(['servico' => $servico->load('macro')]);
    }

    public function deleteService(Servico $servico): JsonResponse
    {
        $servico->delete();
        return response()->json(['message' => 'Service deleted.']);
    }

    public function saveDepartment(Request $request, ?Departamento $departamento = null): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:64'],
            'descricao' => ['nullable', 'string', 'max:250'],
            'ativo' => ['boolean'],
        ]);

        $departamento = $departamento ? tap($departamento)->update($data) : Departamento::create($data);
        return response()->json(['departamento' => $departamento]);
    }

    public function deleteDepartment(Departamento $departamento): JsonResponse
    {
        $departamento->delete();
        return response()->json(['message' => 'Department deleted.']);
    }

    public function saveLocal(Request $request, ?Local $local = null): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:20'],
        ]);

        $local = $local ? tap($local)->update($data) : Local::create($data);
        return response()->json(['local' => $local]);
    }

    public function deleteLocal(Local $local): JsonResponse
    {
        $local->delete();
        return response()->json(['message' => 'Counter type deleted.']);
    }

    public function savePriority(Request $request, ?Prioridade $prioridade = null): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:64'],
            'descricao' => ['nullable', 'string', 'max:100'],
            'peso' => ['required', 'integer', 'min:0'],
            'cor' => ['required', 'string', 'max:20'],
            'ativo' => ['boolean'],
        ]);

        $prioridade = $prioridade ? tap($prioridade)->update($data) : Prioridade::create($data);
        return response()->json(['prioridade' => $prioridade]);
    }

    public function deletePriority(Prioridade $prioridade): JsonResponse
    {
        $prioridade->delete();
        return response()->json(['message' => 'Priority deleted.']);
    }

    public function saveProfile(Request $request, ?Perfil $perfil = null): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:50'],
            'descricao' => ['nullable', 'string', 'max:150'],
            'modulos' => ['required', 'array'],
            'modulos.*' => ['string'],
        ]);

        $perfil = $perfil ? tap($perfil)->update($data) : Perfil::create($data);
        return response()->json(['perfil' => $perfil]);
    }

    public function deleteProfile(Perfil $perfil): JsonResponse
    {
        $perfil->delete();
        return response()->json(['message' => 'Profile deleted.']);
    }

    public function saveWebhook(Request $request, ?Webhook $webhook = null): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'url' => ['required', 'url', 'max:255'],
            'events' => ['required', 'array'],
            'headers' => ['nullable', 'array'],
            'enabled' => ['boolean'],
        ]);

        $webhook = $webhook ? tap($webhook)->update($data) : Webhook::create($data);
        return response()->json(['webhook' => $webhook]);
    }

    public function deleteWebhook(Webhook $webhook): JsonResponse
    {
        $webhook->delete();
        return response()->json(['message' => 'Webhook deleted.']);
    }
}
