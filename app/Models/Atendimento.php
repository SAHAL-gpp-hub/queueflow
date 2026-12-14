<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Atendimento extends Model
{
    protected $table = 'atendimentos';

    public const STATUS_EMITIDA = 'emitida';
    public const STATUS_CHAMADO = 'chamado';
    public const STATUS_INICIADO = 'iniciado';
    public const STATUS_ENCERRADO = 'encerrado';
    public const STATUS_NAO_COMPARECEU = 'nao_compareceu';
    public const STATUS_CANCELADA = 'cancelada';
    public const STATUS_ERRO_TRIAGEM = 'erro_triagem';

    public const RESOLUCAO_RESOLVIDO = 'resolvido';
    public const RESOLUCAO_PENDENTE = 'pendente';

    protected $fillable = [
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
            'num_local' => 'integer',
            'senha_numero' => 'integer',
            'tempo_espera' => 'integer',
            'tempo_deslocamento' => 'integer',
            'tempo_atendimento' => 'integer',
            'tempo_permanencia' => 'integer',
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

    public function usuarioTri(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_tri_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function local(): BelongsTo
    {
        return $this->belongsTo(Local::class);
    }

    public function pai(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class, 'pai_id');
    }

    public function codificados(): HasMany
    {
        return $this->hasMany(AtendimentoCodificado::class, 'atendimento_id');
    }
}
