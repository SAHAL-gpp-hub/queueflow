<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicoUnidade extends Model
{
    protected $table = 'servico_unidade';

    public $incrementing = false;
    protected $primaryKey = null;

    public const TIPO_TODOS = 1;
    public const TIPO_NORMAL = 2;
    public const TIPO_PRIORIDADE = 3;

    protected $fillable = [
        'unidade_id',
        'servico_id',
        'departamento_id',
        'sigla',
        'ativo',
        'peso',
        'tipo',
        'numero_inicial',
        'numero_final',
        'incremento',
        'maximo',
        'mensagem',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'peso' => 'integer',
            'tipo' => 'integer',
            'numero_inicial' => 'integer',
            'numero_final' => 'integer',
            'incremento' => 'integer',
            'maximo' => 'integer',
        ];
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    public function departamento(): BelongsTo
    {
        return $this->belongsTo(Departamento::class);
    }
}
