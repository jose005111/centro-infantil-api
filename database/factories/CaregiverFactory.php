<?php

namespace Database\Factories;

use App\Enums\CaregiverFunction;
use App\Models\Caregiver;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Caregiver>
 */
class CaregiverFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => null,
            'nome_completo' => fake()->randomElement([
                'Cecilia Mateus',
                'Ana Paulo',
                'Joana Nhonga',
                'Teresa Bunga',
            ]),
            'numero_documento' => fake()->unique()->numerify('#########'),
            'telefone' => '9'.fake()->numerify('########'),
            'morada' => 'Rua '.fake()->numberBetween(1, 200).', Luanda',
            'funcao' => CaregiverFunction::Cuidadora->value,
            'activo' => true,
        ];
    }

    public function activa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'activo' => true,
        ]);
    }

    public function comConta(): static
    {
        return $this->state(fn (array $attributes): array => [
            'user_id' => User::factory()->cuidadora(),
        ]);
    }
}
