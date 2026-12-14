<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ViewAtendimento extends Model
{
    protected $table = 'view_atendimentos';
    public $incrementing = false;
    public $timestamps = false;

    protected $appends = ['senha_formatada'];

    protected function casts(): array
    {
        return [
            'dt_age' => 'datetime',
            'dt_cheg' => 'datetime',
            'dt_cha' => 'datetime',
            'dt_ini' => 'datetime',
            'dt_fim' => 'datetime',
        ];
    }

    public function getSenhaFormatadaAttribute(): string
    {
        return $this->senha_sigla . str_pad((string) $this->senha_numero, 3, '0', STR_PAD_LEFT);
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    public function prioridade(): BelongsTo
    {
        return $this->belongsTo(Prioridade::class);
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }
}
