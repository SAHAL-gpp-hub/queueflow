<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PainelSenha extends Model
{
    protected $table = 'painel_senhas';
    public $timestamps = false;

    protected $fillable = [
        'unidade_id',
        'servico_id',
        'num_senha',
        'sig_senha',
        'msg_senha',
        'local',
        'num_local',
        'peso',
        'prioridade',
        'cor_prioridade',
        'nome_cliente',
        'documento_cliente',
        'created_at',
    ];

    protected $appends = ['senha_formatada'];

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
            'num_senha' => 'integer',
            'num_local' => 'integer',
            'peso' => 'integer',
        ];
    }

    public function getSenhaFormatadaAttribute(): string
    {
        return $this->sig_senha . str_pad((string) $this->num_senha, 3, '0', STR_PAD_LEFT);
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }
}
