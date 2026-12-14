<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\ResolvesCurrentUnit;
use App\Http\Controllers\Controller;
use App\Models\Atendimento;
use App\Models\Metadata;
use App\Models\Perfil;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ResolvesCurrentUnit;

    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'login' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('login', $data['login'])
            ->orWhere('email', $data['login'])
            ->first();

        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Invalid credentials.'], 422);
        }

        if (!$user->ativo) {
            return response()->json(['message' => 'This user account is inactive.'], 403);
        }

        $user->update([
            'ultimo_acesso' => now(),
            'ip' => $request->ip(),
        ]);

        $token = $user->createToken('spa-token')->plainTextToken;

        return response()->json([
            'token' => $token,
            'user' => $this->buildUserPayload($user, $request),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()?->currentAccessToken()?->delete();

        return response()->json(['message' => 'Logged out.']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'user' => $this->buildUserPayload($request->user(), $request),
        ]);
    }

    public function setUnit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'unidade_id' => ['required', 'integer', 'exists:unidades,id'],
        ]);

        $user = $request->user();
        $unit = Unidade::where('ativo', true)->findOrFail($data['unidade_id']);

        if (!$user->admin && !$user->lotacoes()->where('unidade_id', $unit->id)->exists()) {
            return response()->json(['message' => 'You are not allocated to this branch.'], 403);
        }

        Metadata::setVal('user', $user->id, 'session', 'unidade', $unit->id);

        return response()->json([
            'user' => $this->buildUserPayload($user, $request),
        ]);
    }

    public function dashboard(Request $request): JsonResponse
    {
        $unit = $this->resolveCurrentUnit($request);
        if (!$unit) {
            return response()->json(['unit' => null, 'stats' => null]);
        }

        $waiting = Atendimento::where('unidade_id', $unit->id)->where('status', Atendimento::STATUS_EMITIDA)->count();
        $called = Atendimento::where('unidade_id', $unit->id)->where('status', Atendimento::STATUS_CHAMADO)->count();
        $inProgress = Atendimento::where('unidade_id', $unit->id)->where('status', Atendimento::STATUS_INICIADO)->count();
        $finished = Atendimento::where('unidade_id', $unit->id)->where('status', Atendimento::STATUS_ENCERRADO)->count();
        $avgWait = (int) round((float) Atendimento::where('unidade_id', $unit->id)->whereNotNull('tempo_espera')->avg('tempo_espera'));

        return response()->json([
            'unit' => $unit,
            'stats' => [
                'waiting' => $waiting,
                'called' => $called,
                'in_progress' => $inProgress,
                'finished' => $finished,
                'avg_wait_seconds' => $avgWait,
            ],
        ]);
    }

    private function buildUserPayload(User $user, Request $request): array
    {
        $units = $user->admin
            ? Unidade::where('ativo', true)->orderBy('nome')->get(['id', 'nome', 'descricao'])
            : Unidade::where('ativo', true)
                ->whereIn('id', $user->lotacoes()->pluck('unidade_id'))
                ->orderBy('nome')
                ->get(['id', 'nome', 'descricao']);

        $currentUnit = $this->resolveCurrentUnit($request, $user);
        $modules = $user->admin ? array_keys(Perfil::ALL_MODULES) : [];

        if (!$user->admin && $currentUnit) {
            $lotacao = $user->lotacoes()->with('perfil')->where('unidade_id', $currentUnit->id)->first();
            $modules = $lotacao?->perfil?->modulos ?? [];
        }

        return [
            'id' => $user->id,
            'login' => $user->login,
            'name' => $user->name,
            'sobrenome' => $user->sobrenome,
            'full_name' => $user->full_name,
            'email' => $user->email,
            'admin' => $user->admin,
            'current_unit' => $currentUnit,
            'units' => $units,
            'modules' => $modules,
        ];
    }
}
