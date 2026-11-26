<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\EnrollmentClassHistoryPolicy;
use Database\Factories\EnrollmentClassHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $enrollment_id
 * @property int $academic_year_id
 * @property int $school_class_id
 * @property Carbon $data_inicio
 * @property Carbon|null $data_fim
 * @property int $changed_by
 * @property-read SchoolClass|null $schoolClass
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(EnrollmentClassHistoryPolicy::class)]
#[Fillable([
    'enrollment_id',
    'academic_year_id',
    'school_class_id',
    'data_inicio',
    'data_fim',
    'motivo',
    'changed_by',
])]
#[Hidden(['aberta_chave'])]
class EnrollmentClassHistory extends Model
{
    /** @use HasFactory<EnrollmentClassHistoryFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data_inicio' => 'date',
            'data_fim' => 'date',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function changedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'changed_by');
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        if (in_array($perfil, [UserProfile::Cuidadora->value, UserProfile::Encarregado->value], true)) {
            $query->whereHas('enrollment', function (Builder $enrollmentQuery) use ($user): void {
                Enrollment::applyVisibleToConstraint($enrollmentQuery, $user);
            });
        } else {
            $query->whereRaw('1 = 0');
        }

        $query->distinct();
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        self::applyVisibleToConstraint($query, $user);
    }
}
