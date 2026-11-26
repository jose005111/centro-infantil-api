<?php

namespace Database\Factories;

use App\Models\DocumentSequence;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DocumentSequence>
 */
class DocumentSequenceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'tipo' => fake()->unique()->word(),
            'ano' => fake()->year(),
            'ultimo_numero' => fake()->numberBetween(0, 1000),
        ];
    }
}
