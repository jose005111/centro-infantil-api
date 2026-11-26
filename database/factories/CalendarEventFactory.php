<?php

namespace Database\Factories;

use App\Models\CalendarEvent;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<CalendarEvent> */
class CalendarEventFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => fake()->sentence(3),
            'descricao' => fake()->optional()->paragraph(),
            'inicio_em' => fake()->dateTimeBetween('now', '+1 month'),
            'fim_em' => fake()->optional()->dateTimeBetween('+1 month', '+2 months'),
            'local' => fake()->optional()->word(),
            'para_todos' => false,
            'publicado_em' => null,
            'created_by' => User::factory(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'publicado_em' => now(),
        ]);
    }
}
