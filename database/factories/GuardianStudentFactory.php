<?php

namespace Database\Factories;

use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<GuardianStudent> */
class GuardianStudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guardian_id' => Guardian::factory(),
            'student_id' => Student::factory(),
            'parentesco' => fake()->randomElement(['mae', 'pai', 'avo', 'tio', 'outro']),
            'e_principal' => false,
            'e_responsavel_financeiro' => false,
            'pode_levantar_aluno' => true,
            'pode_consultar' => true,
        ];
    }

    public function principal(): static
    {
        return $this->state(fn (array $attributes) => [
            'e_principal' => true,
            'e_responsavel_financeiro' => true,
        ]);
    }

    public function pickupOnly(): static
    {
        return $this->state(fn (array $attributes) => [
            'pode_levantar_aluno' => true,
            'pode_consultar' => false,
        ]);
    }
}
