<?php

namespace App\Http\Controllers\Api\Concerns;

use App\Models\Metadata;
use App\Models\Unidade;
use App\Models\User;
use Illuminate\Http\Request;

trait ResolvesCurrentUnit
{
    protected function resolveCurrentUnit(Request $request, ?User $user = null): ?Unidade
    {
        $user = $user ?? $request->user();
        if (!$user) {
            return null;
        }

        $unitId = $request->integer('unidade_id')
            ?: (int) Metadata::getVal('user', $user->id, 'session', 'unidade', 0);

        $unit = $unitId ? Unidade::where('ativo', true)->find($unitId) : null;

        if (!$unit) {
            $unit = $user->admin
                ? Unidade::where('ativo', true)->orderBy('id')->first()
                : Unidade::where('ativo', true)
                    ->whereIn('id', $user->lotacoes()->pluck('unidade_id'))
                    ->orderBy('id')
                    ->first();

            if ($unit) {
                Metadata::setVal('user', $user->id, 'session', 'unidade', $unit->id);
            }
        }

        return $unit;
    }
}
