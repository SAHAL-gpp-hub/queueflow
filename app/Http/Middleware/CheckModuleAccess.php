<?php

namespace App\Http\Middleware;

use App\Models\Metadata;
use App\Models\Unidade;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckModuleAccess
{
    public function handle(Request $request, Closure $next, string $module): Response
    {
        $user = $request->user();
        if (!$user || !$user->ativo) {
            return response()->json(['message' => 'Unauthenticated or inactive user.'], 401);
        }

        if ($module === 'admin') {
            if (!$user->admin) {
                return response()->json(['message' => 'Administrator privileges required.'], 403);
            }
            return $next($request);
        }

        $unitId = $request->integer('unidade_id')
            ?: (int) Metadata::getVal('user', $user->id, 'session', 'unidade', 0);

        if (!$unitId) {
            $firstUnit = $user->admin
                ? Unidade::where('ativo', true)->value('id')
                : $user->lotacoes()->value('unidade_id');
            $unitId = (int) $firstUnit;
        }

        if (!$user->hasModuleAccess($module, $unitId)) {
            return response()->json(['message' => "Access denied to module: {$module}"], 403);
        }

        return $next($request);
    }
}
