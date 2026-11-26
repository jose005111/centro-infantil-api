<?php

namespace Database\Factories;

use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CalendarEvent>
 */
class CalendarEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => fake()->sentence(3),
            'descricao' => fake()->paragraph(),
            'inicio_em' => now('Africa/Luanda')->addDay(),
            'fim_em' => null,
            'local' => fake()->address(),
            'para_todos' => false,
            'publicado_em' => null,
            'created_by' => User::factory(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'publicado_em' => now('Africa/Luanda')->subDay(),
        ]);
    }

    public function paraTodos(): static
    {
        return $this->state(fn (array $attributes): array => [
            'para_todos' => true,
        ]);
    }
}
