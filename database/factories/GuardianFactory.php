<?php

namespace Database\Factories;

use App\Models\Guardian;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Guardian>
 */
class GuardianFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'nome_completo' => fake()->randomElement([
                'Maria Silva',
                'Joao Bento',
                'Ana Costa',
                'Pedro Nhonga',
            ]),
            'tipo_documento' => 'BI',
            'numero_documento' => fake()->unique()->numerify('#########'),
            'telefone' => '9'.fake()->numerify('########'),
            'telefone_alternativo' => null,
            'email' => fake()->unique()->safeEmail(),
            'morada' => 'Rua '.fake()->numberBetween(1, 200).', Luanda',
            'profissao' => fake()->randomElement(['Professor', 'Enfermeiro', 'Comerciante', 'Funcionario publico']),
            'local_trabalho' => 'Luanda',
        ];
    }

    public function comConta(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => User::factory()->encarregado(),
        ]);
    }
}
