<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\UserPolicy;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\HasApiTokens;

/**
 * @property UserProfile $perfil
 * @property Carbon|null $ultimo_acesso_em
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(UserPolicy::class)]
#[Fillable([
    'nome',
    'nome_utilizador',
    'email',
    'telefone',
    'password',
    'perfil',
    'activo',
    'deve_alterar_password',
    'ultimo_acesso_em',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory, Notifiable, SoftDeletes;

    protected function casts(): array
    {
        return [
            'perfil' => UserProfile::class,
            'activo' => 'boolean',
            'deve_alterar_password' => 'boolean',
            'ultimo_acesso_em' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class);
    }

    public function guardian(): HasOne
    {
        return $this->hasOne(Guardian::class);
    }

    public function caregiver(): HasOne
    {
        return $this->hasOne(Caregiver::class);
    }
}
