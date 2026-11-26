<?php

namespace App\Models;

use App\Enums\EnrollmentStatus;
use App\Enums\SchoolShift;
use App\Enums\UserProfile;
use App\Policies\SchoolClassPolicy;
use Database\Factories\SchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $academic_year_id
 * @property int $grade_level_id
 * @property string $nome
 * @property SchoolShift $turno
 * @property int $capacidade
 * @property-read AcademicYear|null $academicYear
 * @property-read GradeLevel|null $gradeLevel
 * @property-read Collection<int, CalendarEvent> $calendarEvents
 * @property-read Collection<int, Announcement> $announcements
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(SchoolClassPolicy::class)]
#[Fillable([
    'academic_year_id',
    'grade_level_id',
    'nome',
    'idade_minima',
    'idade_maxima',
    'turno',
    'sala',
    'capacidade',
])]
class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'idade_minima' => 'integer',
            'idade_maxima' => 'integer',
            'turno' => SchoolShift::class,
            'capacidade' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function caregivers(): BelongsToMany
    {
        return $this->belongsToMany(Caregiver::class, 'caregiver_school_class')
            ->withPivot(['e_responsavel', 'data_inicio', 'data_fim'])
            ->withTimestamps();
    }

    public function caregiverAssignments(): HasMany
    {
        return $this->hasMany(CaregiverSchoolClass::class);
    }

    public function classHistories(): HasMany
    {
        return $this->hasMany(EnrollmentClassHistory::class);
    }

    public function calendarEvents(): BelongsToMany
    {
        return $this->belongsToMany(CalendarEvent::class, 'calendar_event_school_class')
            ->withTimestamps();
    }

    public function announcements(): BelongsToMany
    {
        return $this->belongsToMany(Announcement::class, 'announcement_school_class')
            ->withTimestamps();
    }

    public static function applyAssignedToConstraint(Builder $query, User $user): void
    {
        $query->whereHas('caregiverAssignments', function (Builder $assignmentQuery) use ($user): void {
            $assignmentQuery->whereHas('caregiver', function (Builder $caregiverQuery) use ($user): void {
                $caregiverQuery->where('user_id', $user->getKey());
            })
                ->where('data_inicio', '<=', today()->toDateString())
                ->where(function (Builder $dateQuery): void {
                    $dateQuery->whereNull('data_fim')
                        ->orWhere('data_fim', '>', today()->toDateString());
                });
        });
    }

    #[Scope]
    protected function assignedTo(Builder $query, User $user): void
    {
        self::applyAssignedToConstraint($query, $user);
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        match ($perfil) {
            UserProfile::Cuidadora->value => self::applyAssignedToConstraint($query, $user),
            UserProfile::Encarregado->value => $query->whereHas('enrollments', function (Builder $enrollmentQuery) use ($user): void {
                $enrollmentQuery->where('estado', EnrollmentStatus::Activa->value)
                    ->whereHas('student', function (Builder $studentQuery) use ($user): void {
                        Student::applyVisibleToConstraint($studentQuery, $user);
                    });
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
