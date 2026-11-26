<?php

namespace Database\Factories;

use App\Enums\FeeCategory;
use App\Models\FeeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeType>
 */
class FeeTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->words(2, true),
            'categoria' => FeeCategory::Servico->value,
            'e_mensal' => false,
            'activo' => true,
        ];
    }

    public function propina(): static
    {
        return $this->state(fn (array $attributes): array => [
            'nome' => 'Propina',
            'categoria' => FeeCategory::Propina->value,
            'e_mensal' => true,
            'activo' => true,
        ]);
    }

    public function servico(): static
    {
        return $this->state(fn (array $attributes): array => [
            'categoria' => FeeCategory::Servico->value,
            'e_mensal' => false,
        ]);
    }
}
