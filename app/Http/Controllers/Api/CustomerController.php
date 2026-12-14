<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use App\Models\ViewAtendimento;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = trim((string) $request->query('q', ''));
        $customers = Cliente::when($q !== '', function ($query) use ($q) {
            $query->where('nome', 'ilike', "%{$q}%")
                ->orWhere('documento', 'ilike', "%{$q}%")
                ->orWhere('email', 'ilike', "%{$q}%");
        })
            ->orderBy('nome')
            ->paginate(20);

        return response()->json(['customers' => $customers]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'documento' => ['required', 'string', 'max:30', 'unique:clientes,documento'],
            'email' => ['nullable', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:25'],
            'dt_nascimento' => ['nullable', 'date'],
            'genero' => ['nullable', 'string', 'max:1'],
            'observacao' => ['nullable', 'string'],
            'end_pais' => ['nullable', 'string', 'max:2'],
            'end_cidade' => ['nullable', 'string', 'max:60'],
            'end_estado' => ['nullable', 'string', 'max:10'],
            'end_cep' => ['nullable', 'string', 'max:25'],
            'end_logradouro' => ['nullable', 'string', 'max:100'],
            'end_numero' => ['nullable', 'string', 'max:15'],
            'end_complemento' => ['nullable', 'string', 'max:30'],
        ]);

        $customer = Cliente::create($data);
        return response()->json(['customer' => $customer], 201);
    }

    public function update(Request $request, Cliente $cliente): JsonResponse
    {
        $data = $request->validate([
            'nome' => ['required', 'string', 'max:100'],
            'documento' => ['required', 'string', 'max:30', "unique:clientes,documento,{$cliente->id}"],
            'email' => ['nullable', 'email', 'max:120'],
            'telefone' => ['nullable', 'string', 'max:25'],
            'dt_nascimento' => ['nullable', 'date'],
            'genero' => ['nullable', 'string', 'max:1'],
            'observacao' => ['nullable', 'string'],
            'end_pais' => ['nullable', 'string', 'max:2'],
            'end_cidade' => ['nullable', 'string', 'max:60'],
            'end_estado' => ['nullable', 'string', 'max:10'],
            'end_cep' => ['nullable', 'string', 'max:25'],
            'end_logradouro' => ['nullable', 'string', 'max:100'],
            'end_numero' => ['nullable', 'string', 'max:15'],
            'end_complemento' => ['nullable', 'string', 'max:30'],
        ]);

        $cliente->update($data);
        return response()->json(['customer' => $cliente]);
    }

    public function tickets(Cliente $cliente): JsonResponse
    {
        $tickets = ViewAtendimento::with(['unidade', 'servico', 'prioridade', 'usuario'])
            ->where('cliente_id', $cliente->id)
            ->orderByDesc('dt_cheg')
            ->limit(100)
            ->get();

        return response()->json([
            'customer' => $cliente,
            'tickets' => $tickets,
        ]);
    }
}
