<?php

namespace Database\Factories;

use App\Models\AcademicRecord;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademicRecord> */
class AcademicRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'necessidades_especiais' => fake()->optional()->sentence(),
            'observacoes_gerais' => fake()->optional()->sentence(),
            'parecer_final' => fake()->optional()->paragraph(),
            'updated_by' => User::factory(),
        ];
    }
}
