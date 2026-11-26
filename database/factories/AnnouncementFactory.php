<?php

namespace Database\Factories;

use App\Models\Announcement;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Announcement> */
class AnnouncementFactory extends Factory
{
    public function definition(): array
    {
        return [
            'titulo' => fake()->sentence(3),
            'conteudo' => fake()->paragraph(),
            'para_todos' => false,
            'publicado_em' => null,
            'expira_em' => fake()->optional()->dateTimeBetween('+1 month', '+3 months'),
            'created_by' => User::factory(),
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes) => [
            'para_todos' => true,
            'publicado_em' => now(),
        ]);
    }
}
