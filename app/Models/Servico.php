<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Servico extends Model
{
    use SoftDeletes;

    protected $table = 'servicos';

    protected $fillable = ['macro_id', 'nome', 'descricao', 'ativo', 'peso'];

    protected function casts(): array
    {
        return [
            'ativo' => 'boolean',
            'peso' => 'integer',
        ];
    }

    public function macro(): BelongsTo
    {
        return $this->belongsTo(Servico::class, 'macro_id');
    }

    public function subServicos(): HasMany
    {
        return $this->hasMany(Servico::class, 'macro_id');
    }

    public function servicosUnidade(): HasMany
    {
        return $this->hasMany(ServicoUnidade::class);
    }
}
