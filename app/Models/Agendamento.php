<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Agendamento extends Model
{
    protected $table = 'agendamentos';

    public const SITUACAO_AGENDADO = 'agendado';
    public const SITUACAO_CONFIRMADO = 'confirmado';
    public const SITUACAO_NAO_COMPARECEU = 'nao_compareceu';

    protected $fillable = [
        'cliente_id',
        'unidade_id',
        'servico_id',
        'data',
        'hora',
        'situacao',
        'data_confirmacao',
        'oid',
    ];

    protected function casts(): array
    {
        return [
            'data' => 'date:Y-m-d',
            'data_confirmacao' => 'datetime',
        ];
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }
}
