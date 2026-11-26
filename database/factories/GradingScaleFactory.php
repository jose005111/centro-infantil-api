<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\GradingScale;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingScale>
 */
class GradingScaleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'nome' => 'Escala '.fake()->unique()->numerify('######'),
            'valor_minimo' => 0,
            'valor_maximo' => 10,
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
