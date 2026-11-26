<?php

namespace App\Models;

use App\Policies\AcademicYearPolicy;
use Database\Factories\AcademicYearFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $nome
 * @property Carbon $data_inicio
 * @property Carbon $data_fim
 * @property bool $activo
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Collection<int, Enrollment> $enrollments
 * @property-read Collection<int, SchoolClass> $schoolClasses
 * @property-read Collection<int, EnrollmentClassHistory> $classHistories
 * @property-read Collection<int, FeePrice> $feePrices
 * @property-read Collection<int, LateFeeRule> $lateFeeRules
 * @property-read Collection<int, GradingScale> $gradingScales
 * @property-read Collection<int, EvaluationPeriod> $evaluationPeriods
 */
#[UsePolicy(AcademicYearPolicy::class)]
#[Fillable(['nome', 'data_inicio', 'data_fim', 'activo'])]
#[Hidden(['activa_chave'])]
class AcademicYear extends Model
{
    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'data_fim' => 'date',
            'activo' => 'boolean',
        ];
    }

    public function schoolClasses(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function classHistories(): HasMany
    {
        return $this->hasMany(EnrollmentClassHistory::class);
    }

    public function feePrices(): HasMany
    {
        return $this->hasMany(FeePrice::class);
    }

    public function lateFeeRules(): HasMany
    {
        return $this->hasMany(LateFeeRule::class);
    }

    public function gradingScales(): HasMany
    {
        return $this->hasMany(GradingScale::class);
    }

    public function evaluationPeriods(): HasMany
    {
        return $this->hasMany(EvaluationPeriod::class);
    }
}
