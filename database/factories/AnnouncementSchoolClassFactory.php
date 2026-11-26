<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\AnnouncementSchoolClass;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AnnouncementSchoolClass>
 */
class AnnouncementSchoolClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'announcement_id' => Announcement::factory(),
            'school_class_id' => SchoolClass::factory(),
        ];
    }
}
