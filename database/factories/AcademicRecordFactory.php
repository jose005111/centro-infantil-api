<?php

namespace Database\Factories;

use App\Models\AcademicRecord;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicRecord>
 */
class AcademicRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'necessidades_especiais' => null,
            'observacoes_gerais' => null,
            'parecer_final' => null,
            'updated_by' => User::factory(),
        ];
    }

    public function comParecer(): static
    {
        return $this->state(fn (array $attributes): array => [
            'parecer_final' => 'Criança com progresso satisfatório.',
        ]);
    }
}
