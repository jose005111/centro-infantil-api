<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\DailyRecord;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<DailyRecord> */
class DailyRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'data' => fake()->date(),
            'presenca' => AttendanceStatus::Presente,
            'participacao' => fake()->optional()->word(),
            'comportamento' => fake()->optional()->word(),
            'alimentacao' => fake()->optional()->word(),
            'descanso' => fake()->optional()->word(),
            'actividades' => fake()->optional()->sentence(),
            'observacoes' => fake()->optional()->sentence(),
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
