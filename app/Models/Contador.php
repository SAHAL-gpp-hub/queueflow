<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Contador extends Model
{
    protected $table = 'contadores';

    public $incrementing = false;
    protected $primaryKey = null;

    protected $fillable = ['unidade_id', 'servico_id', 'numero'];

    protected function casts(): array
    {
        return ['numero' => 'integer'];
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
