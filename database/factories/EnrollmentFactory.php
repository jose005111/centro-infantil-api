<?php

namespace Database\Factories;

use App\Enums\EnrollmentStatus;
use App\Enums\EnrollmentType;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Enrollment>
 */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'numero_matricula' => 'MAT-'.fake()->unique()->numerify('######'),
            'student_id' => Student::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'school_class_id' => fn (array $attributes) => SchoolClass::factory()
                ->state(['academic_year_id' => $attributes['academic_year_id']]),
            'tipo' => fake()->randomElement(EnrollmentType::cases())->value,
            'estado' => EnrollmentStatus::Activa->value,
            'data_matricula' => today('Africa/Luanda')->toDateString(),
            'observacoes' => null,
            'registered_by' => User::factory(),
        ];
    }

    public function pendente(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => EnrollmentStatus::Pendente->value,
            'school_class_id' => null,
        ]);
    }

    public function activa(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => EnrollmentStatus::Activa->value,
        ]);
    }
}
