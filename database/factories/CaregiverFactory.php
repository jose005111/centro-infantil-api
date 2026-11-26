<?php

namespace Database\Factories;

use App\Enums\CaregiverFunction;
use App\Models\Caregiver;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Caregiver> */
class CaregiverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome_completo' => fake()->name(),
            'numero_documento' => fake()->unique()->numerify('#########'),
            'telefone' => fake()->phoneNumber(),
            'morada' => fake()->optional()->address(),
            'funcao' => CaregiverFunction::Educadora,
            'activo' => true,
        ];
    }

    public function cuidadora(): static
    {
        return $this->state(fn (array $attributes) => [
            'funcao' => CaregiverFunction::Cuidadora,
        ]);
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }
}
