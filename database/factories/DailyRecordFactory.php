<?php

namespace Database\Factories;

use App\Enums\AttendanceStatus;
use App\Models\DailyRecord;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DailyRecord>
 */
class DailyRecordFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'data' => today('Africa/Luanda')->toDateString(),
            'presenca' => AttendanceStatus::Presente->value,
            'participacao' => null,
            'comportamento' => null,
            'alimentacao' => null,
            'descanso' => null,
            'actividades' => null,
            'observacoes' => null,
            'recorded_by' => User::factory(),
        ];
    }

    public function ausente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'presenca' => AttendanceStatus::Ausente->value,
        ]);
    }

    public function atrasado(): static
    {
        return $this->state(fn (array $attributes): array => [
            'presenca' => AttendanceStatus::Atrasado->value,
        ]);
    }

    public function justificado(): static
    {
        return $this->state(fn (array $attributes): array => [
            'presenca' => AttendanceStatus::Justificado->value,
        ]);
    }
}
