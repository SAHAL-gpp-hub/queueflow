<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Prioridade extends Model
{
    use SoftDeletes;

    protected $table = 'prioridades';

    protected $fillable = ['nome', 'descricao', 'peso', 'cor', 'ativo'];

    protected function casts(): array
    {
        return [
            'peso' => 'integer',
            'ativo' => 'boolean',
        ];
    }
}
