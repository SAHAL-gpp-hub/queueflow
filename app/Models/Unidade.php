<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Unidade extends Model
{
    use SoftDeletes;

    protected $table = 'unidades';

    protected $fillable = [
        'nome',
        'descricao',
        'ativo',
        'timezone',
        'impressao_cabecalho',
        'impressao_rodape',
        'impressao_exibir_data',
        'impressao_exibir_prioridade',
        'impressao_exibir_nome_unidade',
        'impressao_exibir_nome_servico',
        'impressao_exibir_mensagem_servico',
    ];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'impressao_exibir_data' => 'boolean',
            'impressao_exibir_prioridade' => 'boolean',
            'impressao_exibir_nome_unidade' => 'boolean',
            'impressao_exibir_nome_servico' => 'boolean',
            'impressao_exibir_mensagem_servico' => 'boolean',
        ];
    }

    public function servicosUnidade(): HasMany
    {
        return $this->hasMany(ServicoUnidade::class);
    }

    public function lotacoes(): HasMany
    {
        return $this->hasMany(Lotacao::class);
    }

    public function paineis(): HasMany
    {
        return $this->hasMany(Painel::class);
    }
}
