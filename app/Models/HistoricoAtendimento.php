<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistoricoAtendimento extends Model
{
    protected $table = 'historico_atendimentos';
    public $incrementing = false;

    protected $fillable = [
        'id',
        'unidade_id',
        'servico_id',
        'prioridade_id',
        'usuario_id',
        'usuario_tri_id',
        'cliente_id',
        'local_id',
        'pai_id',
        'num_local',
        'senha_sigla',
        'senha_numero',
        'dt_age',
        'dt_cheg',
        'dt_cha',
        'dt_ini',
        'dt_fim',
        'tempo_espera',
        'tempo_deslocamento',
        'tempo_atendimento',
        'tempo_permanencia',
        'status',
        'resolucao',
        'observacao',
    ];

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
}
