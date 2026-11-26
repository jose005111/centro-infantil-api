<?php

namespace App\Models;

use Database\Factories\CalendarEventSchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $calendar_event_id
 * @property int $school_class_id
 * @property-read CalendarEvent|null $calendarEvent
 * @property-read SchoolClass|null $schoolClass
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['calendar_event_id', 'school_class_id'])]
class CalendarEventSchoolClass extends Model
{
    /** @use HasFactory<CalendarEventSchoolClassFactory> */
    use HasFactory;

    protected $table = 'calendar_event_school_class';

    public function calendarEvent(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
