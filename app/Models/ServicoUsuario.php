<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicoUsuario extends Model
{
    protected $table = 'servico_usuario';

    public $incrementing = false;
    protected $primaryKey = null;

    protected $fillable = ['unidade_id', 'servico_id', 'user_id', 'peso'];

    protected function casts(): array
    {
        return ['peso' => 'integer'];
    }

    public function unidade(): BelongsTo
    {
        return $this->belongsTo(Unidade::class);
    }

    public function servico(): BelongsTo
    {
        return $this->belongsTo(Servico::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
