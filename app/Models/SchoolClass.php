<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_year_id',
    'nome',
    'idade_minima',
    'idade_maxima',
    'turno',
    'sala',
    'capacidade',
])]
class SchoolClass extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'idade_minima' => 'integer',
            'idade_maxima' => 'integer',
            'capacidade' => 'integer',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function caregivers(): BelongsToMany
    {
        return $this->belongsToMany(Caregiver::class, 'caregiver_school_class')
            ->using(CaregiverSchoolClass::class)
            ->withPivot(['id', 'e_responsavel', 'data_inicio', 'data_fim'])
            ->withTimestamps();
    }

    public function caregiverSchoolClasses(): HasMany
    {
        return $this->hasMany(CaregiverSchoolClass::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function feePrices(): HasMany
    {
        return $this->hasMany(FeePrice::class);
    }

    public function calendarEvents(): BelongsToMany
    {
        return $this->belongsToMany(CalendarEvent::class, 'calendar_event_school_class')
            ->using(CalendarEventSchoolClass::class)
            ->withTimestamps();
    }

    public function calendarEventSchoolClasses(): HasMany
    {
        return $this->hasMany(CalendarEventSchoolClass::class);
    }

    public function announcements(): BelongsToMany
    {
        return $this->belongsToMany(Announcement::class, 'announcement_school_class')
            ->using(AnnouncementSchoolClass::class)
            ->withTimestamps();
    }

    public function announcementSchoolClasses(): HasMany
    {
        return $this->hasMany(AnnouncementSchoolClass::class);
    }
}
