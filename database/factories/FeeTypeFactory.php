<?php

namespace Database\Factories;

use App\Enums\FeeCategory;
use App\Models\FeeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<FeeType> */
class FeeTypeFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->unique()->word(),
            'categoria' => FeeCategory::Propina,
            'e_mensal' => true,
            'activo' => true,
        ];
    }

    public function enrolment(): static
    {
        return $this->state(fn (array $attributes) => [
            'categoria' => FeeCategory::Matricula,
            'e_mensal' => false,
        ]);
    }
}
