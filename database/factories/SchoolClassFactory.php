<?php

namespace Database\Factories;

use App\Enums\SchoolShift;
use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SchoolClass>
 */
class SchoolClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'grade_level_id' => GradeLevel::factory(),
            'nome' => 'Turma '.fake()->unique()->numerify('###'),
            'idade_minima' => fake()->numberBetween(2, 5),
            'idade_maxima' => fake()->numberBetween(5, 8),
            'turno' => fake()->randomElement(SchoolShift::cases())->value,
            'sala' => 'Sala '.fake()->numberBetween(1, 20),
            'capacidade' => fake()->numberBetween(15, 30),
        ];
    }
}
