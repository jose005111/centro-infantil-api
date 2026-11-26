<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EnrollmentClassHistory>
 */
class EnrollmentClassHistoryFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'academic_year_id' => fn (array $attributes): int => (int) Enrollment::query()
                ->whereKey($attributes['enrollment_id'])
                ->value('academic_year_id'),
            'school_class_id' => fn (array $attributes) => SchoolClass::factory()
                ->state(['academic_year_id' => $attributes['academic_year_id']]),
            'data_inicio' => today('Africa/Luanda')->toDateString(),
            'data_fim' => null,
            'motivo' => null,
            'changed_by' => User::factory(),
        ];
    }

    public function aberta(): static
    {
        return $this->state(fn (array $attributes): array => [
            'data_inicio' => today('Africa/Luanda')->toDateString(),
            'data_fim' => null,
        ]);
    }
}
