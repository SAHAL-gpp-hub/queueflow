<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Cliente extends Model
{
    protected $table = 'clientes';

    protected $fillable = [
        'nome',
        'documento',
        'email',
        'telefone',
        'dt_nascimento',
        'genero',
        'observacao',
        'end_pais',
        'end_cidade',
        'end_estado',
        'end_cep',
        'end_logradouro',
        'end_numero',
        'end_complemento',
    ];

    protected function casts(): array
    {
        return [
            'dt_nascimento' => 'date:Y-m-d',
        ];
    }

    public function agendamentos(): HasMany
    {
        return $this->hasMany(Agendamento::class);
    }

    public function atendimentos(): HasMany
    {
        return $this->hasMany(ViewAtendimento::class);
    }
}
