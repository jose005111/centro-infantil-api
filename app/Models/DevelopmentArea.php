<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\DevelopmentAreaPolicy;
use Database\Factories\DevelopmentAreaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $nome
 * @property string|null $descricao
 * @property bool $activo
 * @property-read Collection<int, DevelopmentAssessment> $assessments
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(DevelopmentAreaPolicy::class)]
#[Fillable(['nome', 'descricao', 'activo'])]
class DevelopmentArea extends Model
{
    /** @use HasFactory<DevelopmentAreaFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function assessments(): HasMany
    {
        return $this->hasMany(DevelopmentAssessment::class);
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        match ($perfil) {
            UserProfile::Gestor->value,
            UserProfile::Secretaria->value,
            UserProfile::Cuidadora->value,
            UserProfile::Encarregado->value => null,
            default => $query->whereRaw('1 = 0'),
        };

        $query->distinct();
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        self::applyVisibleToConstraint($query, $user);
    }
}
