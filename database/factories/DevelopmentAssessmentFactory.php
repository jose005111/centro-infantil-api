<?php

namespace Database\Factories;

use App\Enums\DevelopmentLevel;
use App\Models\DevelopmentArea;
use App\Models\DevelopmentAssessment;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DevelopmentAssessment> */
class DevelopmentAssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'development_area_id' => DevelopmentArea::factory(),
            'periodo' => fake()->randomElement(['1', '2', '3']),
            'data_avaliacao' => fake()->date(),
            'nivel' => DevelopmentLevel::EmDesenvolvimento,
            'observacao' => fake()->optional()->sentence(),
            'visivel_encarregado' => false,
            'recorded_by' => User::factory(),
        ];
    }

    public function visibleToGuardian(): static
    {
        return $this->state(fn (array $attributes) => [
            'visivel_encarregado' => true,
        ]);
    }
}
