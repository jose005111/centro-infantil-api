<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\GradingScaleLevelPolicy;
use Database\Factories\GradingScaleLevelFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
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
 * @property int $grading_scale_id
 * @property string $designacao
 * @property string|null $descricao
 * @property int $valor_minimo
 * @property int $valor_maximo
 * @property-read GradingScale|null $gradingScale
 * @property-read Collection<int, DevelopmentAssessment> $assessments
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(GradingScaleLevelPolicy::class)]
#[Fillable([
    'grading_scale_id',
    'designacao',
    'descricao',
    'valor_minimo',
    'valor_maximo',
])]
class GradingScaleLevel extends Model
{
    /** @use HasFactory<GradingScaleLevelFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'valor_minimo' => 'integer',
            'valor_maximo' => 'integer',
        ];
    }

    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class);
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
