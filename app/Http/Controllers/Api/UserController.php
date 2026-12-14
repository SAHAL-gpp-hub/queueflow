<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Lotacao;
use App\Models\Perfil;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    use ResolvesCurrentUnit;

    public function index(Request $request): JsonResponse
    {
        $me = $request->user();
        $q = trim((string) $request->query('q', ''));

        $query = User::with(['lotacoes.unidade', 'lotacoes.perfil']);
        if (!$me->admin) {
            $myUnitIds = $me->lotacoes()->pluck('unidade_id');
            $query->whereHas('lotacoes', fn ($l) => $l->whereIn('unidade_id', $myUnitIds));
        }

        $users = $query->when($q !== '', function ($qr) use ($q) {
            $qr->where(function ($sub) use ($q) {
                $sub->where('name', 'ilike', "%{$q}%")
                    ->orWhere('sobrenome', 'ilike', "%{$q}%")
                    ->orWhere('login', 'ilike', "%{$q}%")
                    ->orWhere('email', 'ilike', "%{$q}%");
            });
        })
            ->orderBy('name')
            ->paginate(20);

        return response()->json([
            'users' => $users,
            'units' => $me->admin ? Unidade::where('ativo', true)->orderBy('nome')->get() : Unidade::whereIn('id', $me->lotacoes()->pluck('unidade_id'))->get(),
            'profiles' => Perfil::orderBy('nome')->get(),
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:30', 'unique:users,login'],
            'name' => ['required', 'string', 'max:100'],
            'sobrenome' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'ativo' => ['boolean'],
            'admin' => ['boolean'],
            'lotacoes' => ['nullable', 'array'],
            'lotacoes.*.unidade_id' => ['required', 'integer', 'exists:unidades,id'],
            'lotacoes.*.perfil_id' => ['required', 'integer', 'exists:perfis,id'],
        ]);

        $user = User::create([
            'login' => $data['login'],
            'name' => $data['name'],
            'sobrenome' => $data['sobrenome'] ?? null,
            'email' => $data['email'] ?? null,
            'password' => Hash::make($data['password']),
            'ativo' => $data['ativo'] ?? true,
            'admin' => $request->user()->admin ? ($data['admin'] ?? false) : false,
        ]);

        foreach ($data['lotacoes'] ?? [] as $lot) {
            Lotacao::updateOrCreate(
                ['user_id' => $user->id, 'unidade_id' => $lot['unidade_id']],
                ['perfil_id' => $lot['perfil_id']]
            );
        }

        return response()->json(['user' => $user->load(['lotacoes.unidade', 'lotacoes.perfil'])], 201);
    }

    public function update(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string', 'max:30', "unique:users,login,{$user->id}"],
            'name' => ['required', 'string', 'max:100'],
            'sobrenome' => ['nullable', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:150', "unique:users,email,{$user->id}"],
            'ativo' => ['boolean'],
            'admin' => ['boolean'],
            'lotacoes' => ['nullable', 'array'],
            'lotacoes.*.unidade_id' => ['required', 'integer', 'exists:unidades,id'],
            'lotacoes.*.perfil_id' => ['required', 'integer', 'exists:perfis,id'],
        ]);

        $user->update([
            'login' => $data['login'],
            'name' => $data['name'],
            'sobrenome' => $data['sobrenome'] ?? null,
            'email' => $data['email'] ?? null,
            'ativo' => $data['ativo'] ?? true,
            'admin' => $request->user()->admin ? ($data['admin'] ?? false) : $user->admin,
        ]);

        if (isset($data['lotacoes'])) {
            $keepUnits = [];
            foreach ($data['lotacoes'] as $lot) {
                $keepUnits[] = $lot['unidade_id'];
                Lotacao::updateOrCreate(
                    ['user_id' => $user->id, 'unidade_id' => $lot['unidade_id']],
                    ['perfil_id' => $lot['perfil_id']]
                );
            }
            Lotacao::where('user_id', $user->id)->whereNotIn('unidade_id', $keepUnits)->delete();
        }

        return response()->json(['user' => $user->load(['lotacoes.unidade', 'lotacoes.perfil'])]);
    }

    public function resetPassword(Request $request, User $user): JsonResponse
    {
        $data = $request->validate([
            'password' => ['required', 'string', 'min:6'],
        ]);

        $user->update(['password' => Hash::make($data['password'])]);
        return response()->json(['message' => 'Password updated.']);
    }
}
