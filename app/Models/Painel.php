<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Str;

class Painel extends Model
{
    protected $table = 'paineis';

    protected $fillable = [
        'nome',
        'public_id',
        'unidade_id',
        'cor_fundo_destaque',
        'cor_fundo_rodape',
        'cor_fundo_historico',
        'cor_fundo_relogio',
        'logo_url',
    ];

    protected static function booted(): void
    {
        static::creating(function (Painel $painel) {
            if (empty($painel->public_id)) {
                $painel->public_id = (string) Str::uuid();
            }
        });
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function servicos(): BelongsToMany
    {
        return $this->belongsToMany(Servico::class, 'painel_servicos', 'painel_id', 'servico_id');
    }
}
