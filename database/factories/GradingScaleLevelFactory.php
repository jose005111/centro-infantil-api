<?php

namespace Database\Factories;

use App\Models\GradingScale;
use App\Models\GradingScaleLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradingScaleLevel>
 */
class GradingScaleLevelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'grading_scale_id' => GradingScale::factory(),
            'designacao' => fake()->unique()->word(),
            'descricao' => null,
            'valor_minimo' => fn (array $attributes): int => (int) GradingScale::query()
                ->whereKey($attributes['grading_scale_id'])
                ->value('valor_minimo'),
            'valor_maximo' => fn (array $attributes): int => (int) GradingScale::query()
                ->whereKey($attributes['grading_scale_id'])
                ->value('valor_maximo'),
        ];
    }

    public function comIntervalo(int $valorMinimo, int $valorMaximo): static
    {
        return $this->state(fn (array $attributes): array => [
            'valor_minimo' => $valorMinimo,
            'valor_maximo' => $valorMaximo,
        ]);
    }
}
