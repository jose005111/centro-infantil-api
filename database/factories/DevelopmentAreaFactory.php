<?php

namespace Database\Factories;

use App\Models\DevelopmentArea;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DevelopmentArea> */
class DevelopmentAreaFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->word(),
            'descricao' => fake()->optional()->sentence(),
            'activo' => true,
        ];
    }
}
