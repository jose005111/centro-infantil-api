<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\GradingScalePolicy;
use Database\Factories\GradingScaleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $academic_year_id
 * @property string $nome
 * @property int $valor_minimo
 * @property int $valor_maximo
 * @property bool $activo
 * @property-read int|null $activa_chave
 * @property-read AcademicYear|null $academicYear
 * @property-read Collection<int, GradingScaleLevel> $levels
 * @property-read Collection<int, DevelopmentAssessment> $assessments
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(GradingScalePolicy::class)]
#[Fillable([
    'academic_year_id',
    'nome',
    'valor_minimo',
    'valor_maximo',
    'activo',
])]
#[Hidden(['activa_chave'])]
class GradingScale extends Model
{
    /** @use HasFactory<GradingScaleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'valor_minimo' => 'integer',
            'valor_maximo' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(GradingScaleLevel::class);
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
