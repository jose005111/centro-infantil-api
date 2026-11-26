<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\FeePrice;
use App\Models\FeeType;
use App\Models\GradeLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeePrice>
 */
class FeePriceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'fee_type_id' => FeeType::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'grade_level_id' => null,
            'valor' => '15000.00',
        ];
    }

    public function paraClasse(): static
    {
        return $this->state(fn (array $attributes): array => [
            'grade_level_id' => GradeLevel::factory(),
        ]);
    }
}
