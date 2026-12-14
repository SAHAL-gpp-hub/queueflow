<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AtendimentoCodificado extends Model
{
    protected $table = 'atendimentos_codificados';
    public $timestamps = false;
    public $incrementing = false;
    protected $primaryKey = null;

    protected $fillable = ['servico_id', 'atendimento_id', 'valor_peso'];

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    public function atendimento(): BelongsTo
    {
        return $this->belongsTo(Atendimento::class);
    }
}
