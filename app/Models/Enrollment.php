<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\EnrollmentType;
use App\Enums\UserProfile;
use App\Policies\EnrollmentPolicy;
use Database\Factories\EnrollmentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property string $numero_matricula
 * @property int $student_id
 * @property int $academic_year_id
 * @property int|null $school_class_id
 * @property EnrollmentType $tipo
 * @property EnrollmentStatus $estado
 * @property Carbon $data_matricula
 * @property int $registered_by
 * @property-read Student|null $student
 * @property-read AcademicYear|null $academicYear
 * @property-read SchoolClass|null $schoolClass
 * @property-read AcademicRecord|null $academicRecord
 * @property-read Collection<int, DailyRecord> $dailyRecords
 * @property-read Collection<int, DevelopmentAssessment> $developmentAssessments
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(EnrollmentPolicy::class)]
#[Fillable([
    'numero_matricula',
    'student_id',
    'academic_year_id',
    'school_class_id',
    'tipo',
    'estado',
    'data_matricula',
    'observacoes',
    'registered_by',
])]
class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tipo' => EnrollmentType::class,
            'estado' => EnrollmentStatus::class,
            'data_matricula' => 'date',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function registeredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registered_by');
    }

    public function classHistories(): HasMany
    {
        return $this->hasMany(EnrollmentClassHistory::class);
    }

    public function academicRecord(): HasOne
    {
        return $this->hasOne(AcademicRecord::class);
    }

    public function dailyRecords(): HasMany
    {
        return $this->hasMany(DailyRecord::class);
    }

    public function developmentAssessments(): HasMany
    {
        return $this->hasMany(DevelopmentAssessment::class);
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        match ($perfil) {
            UserProfile::Cuidadora->value => $query->where('estado', EnrollmentStatus::Activa->value)
                ->whereHas('schoolClass', function (Builder $schoolClassQuery) use ($user): void {
                    SchoolClass::applyAssignedToConstraint($schoolClassQuery, $user);
                }),
            UserProfile::Encarregado->value => $query->whereHas('student', function (Builder $studentQuery) use ($user): void {
                Student::applyVisibleToConstraint($studentQuery, $user);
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
