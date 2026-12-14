<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected $fillable = [
        'login',
        'name',
        'sobrenome',
        'email',
        'password',
        'ativo',
        'admin',
        'ultimo_acesso',
        'ip',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $appends = ['full_name'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'ultimo_acesso' => 'datetime',
            'password' => 'hashed',
            'ativo' => 'boolean',
            'admin' => 'boolean',
        ];
    }

    public function getFullNameAttribute(): string
    {
        return trim("{$this->name} {$this->sobrenome}");
    }

    public function lotacoes(): HasMany
    {
        return $this->hasMany(Lotacao::class);
    }

    public function servicosUsuario(): HasMany
    {
        return $this->hasMany(ServicoUsuario::class);
    }

    /**
     * Check if the user has access to a given module key in the specified unit.
     */
    public function hasModuleAccess(string $moduleKey, ?int $unidadeId = null): bool
    {
        if ($this->admin) {
            return true;
        }

        if (!$unidadeId) {
            return false;
        }

        $lotacao = $this->lotacoes()->with('perfil')->where('unidade_id', $unidadeId)->first();
        if (!$lotacao || !$lotacao->perfil) {
            return false;
        }

        return in_array($moduleKey, $lotacao->perfil->modulos ?? [], true);
    }
}
