<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\DevelopmentAssessmentPolicy;
use Database\Factories\DevelopmentAssessmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $enrollment_id
 * @property int $development_area_id
 * @property int $evaluation_period_id
 * @property int $grading_scale_id
 * @property int $grading_scale_level_id
 * @property int $valor
 * @property Carbon $data_avaliacao
 * @property string|null $observacao
 * @property int $recorded_by
 * @property-read Enrollment|null $enrollment
 * @property-read DevelopmentArea|null $developmentArea
 * @property-read EvaluationPeriod|null $evaluationPeriod
 * @property-read GradingScale|null $gradingScale
 * @property-read GradingScaleLevel|null $gradingScaleLevel
 * @property-read User|null $recordedBy
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(DevelopmentAssessmentPolicy::class)]
#[Fillable([
    'enrollment_id',
    'development_area_id',
    'evaluation_period_id',
    'grading_scale_id',
    'grading_scale_level_id',
    'valor',
    'data_avaliacao',
    'observacao',
    'recorded_by',
])]
class DevelopmentAssessment extends Model
{
    /** @use HasFactory<DevelopmentAssessmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'valor' => 'integer',
            'data_avaliacao' => 'date',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function developmentArea(): BelongsTo
    {
        return $this->belongsTo(DevelopmentArea::class);
    }

    public function evaluationPeriod(): BelongsTo
    {
        return $this->belongsTo(EvaluationPeriod::class);
    }

    public function gradingScale(): BelongsTo
    {
        return $this->belongsTo(GradingScale::class);
    }

    public function gradingScaleLevel(): BelongsTo
    {
        return $this->belongsTo(GradingScaleLevel::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        match ($perfil) {
            UserProfile::Gestor->value, UserProfile::Secretaria->value => null,
            UserProfile::Cuidadora->value, UserProfile::Encarregado->value => $query->whereHas('enrollment', function (Builder $enrollmentQuery) use ($user): void {
                Enrollment::applyVisibleToConstraint($enrollmentQuery, $user);
            }),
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
