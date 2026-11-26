<?php

namespace Database\Factories;

use App\Models\CalendarEvent;
use App\Models\CalendarEventSchoolClass;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEventSchoolClass>
 */
class CalendarEventSchoolClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'calendar_event_id' => CalendarEvent::factory(),
            'school_class_id' => SchoolClass::factory(),
        ];
    }
}
