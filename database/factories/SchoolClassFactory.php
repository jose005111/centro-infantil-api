<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<SchoolClass> */
class SchoolClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'nome' => fake()->unique()->bothify('Turma ?##'),
            'idade_minima' => 3,
            'idade_maxima' => 6,
            'turno' => fake()->randomElement(['manha', 'tarde']),
            'sala' => fake()->bothify('Sala ##'),
            'capacidade' => 20,
        ];
    }
}
