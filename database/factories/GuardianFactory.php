<?php

namespace Database\Factories;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Guardian> */
class GuardianFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory()->encarregado(),
            'nome_completo' => fake()->name(),
            'tipo_documento' => 'BI',
            'numero_documento' => fake()->unique()->numerify('#########'),
            'telefone' => fake()->phoneNumber(),
            'telefone_alternativo' => fake()->optional()->phoneNumber(),
            'email' => fake()->optional()->safeEmail(),
            'morada' => fake()->optional()->address(),
            'profissao' => fake()->optional()->jobTitle(),
            'local_trabalho' => fake()->optional()->company(),
        ];
    }

    public function withoutUser(): static
    {
        return $this->state(fn (array $attributes) => [
            'user_id' => null,
        ]);
    }
}
