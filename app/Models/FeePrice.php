<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\FeePricePolicy;
use Database\Factories\FeePriceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $fee_type_id
 * @property int $academic_year_id
 * @property int|null $grade_level_id
 * @property string $valor
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read FeeType|null $feeType
 * @property-read AcademicYear|null $academicYear
 * @property-read GradeLevel|null $gradeLevel
 */
#[UsePolicy(FeePricePolicy::class)]
#[Fillable([
    'fee_type_id',
    'academic_year_id',
    'grade_level_id',
    'valor',
])]
class FeePrice extends Model
{
    /** @use HasFactory<FeePriceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
        ];
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        $query->whereRaw('1 = 0');
    }
}
