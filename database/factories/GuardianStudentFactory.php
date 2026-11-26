<?php

namespace Database\Factories;

use App\Models\Guardian;
use App\Models\GuardianStudent;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GuardianStudent>
 */
class GuardianStudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guardian_id' => Guardian::factory(),
            'student_id' => Student::factory(),
            'parentesco' => fake()->randomElement(['Pai', 'Mae', 'Tio', 'Tia', 'Avo']),
            'e_principal' => false,
            'e_responsavel_financeiro' => false,
            'pode_levantar_aluno' => true,
            'pode_consultar' => false,
        ];
    }

    public function principal(): static
    {
        return $this->state(fn (array $attributes): array => [
            'e_principal' => true,
        ]);
    }

    public function responsavelFinanceiro(): static
    {
        return $this->state(fn (array $attributes): array => [
            'e_responsavel_financeiro' => true,
        ]);
    }
}
