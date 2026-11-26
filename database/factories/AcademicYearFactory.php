<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AcademicYear>
 */
class AcademicYearFactory extends Factory
{
    public function definition(): array
    {
        $ano = fake()->unique()->numberBetween(2020, 2040);

        return [
            'nome' => 'Ano Lectivo '.$ano,
            'data_inicio' => $ano.'-01-15',
            'data_fim' => $ano.'-12-20',
            'activo' => false,
        ];
    }

    public function activo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activo' => true,
        ]);
    }
}
