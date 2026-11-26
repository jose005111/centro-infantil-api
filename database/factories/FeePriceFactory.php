<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\FeePrice;
use App\Models\FeeType;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FeePrice> */
class FeePriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fee_type_id' => FeeType::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'school_class_id' => null,
            'valor' => fake()->randomFloat(2, 5000, 50000),
        ];
    }

    public function forSchoolClass(): static
    {
        return $this->state(function (array $attributes) {
            $schoolClass = SchoolClass::factory()->create();

            return [
                'academic_year_id' => $schoolClass->academic_year_id,
                'school_class_id' => $schoolClass->id,
            ];
        });
    }
}
