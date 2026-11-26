<?php

namespace Database\Factories;

use App\Models\GradeLevel;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GradeLevel>
 */
class GradeLevelFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->randomElement(['Bercario', 'Infancia', 'Pre-escola', 'Primaria']).' '.fake()->unique()->numerify('###'),
            'ordem' => fake()->unique()->numberBetween(1, 1000),
            'activo' => true,
        ];
    }
}
