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

/** @extends Factory<Enrollment> */
class EnrollmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'numero_matricula' => 'M'.fake()->unique()->numerify('######'),
            'student_id' => Student::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'school_class_id' => null,
            'tipo' => EnrollmentType::Nova,
            'estado' => EnrollmentStatus::Pendente,
            'data_matricula' => fake()->date(),
            'observacoes' => fake()->optional()->sentence(),
            'registered_by' => User::factory(),
        ];
    }

    public function activeInClass(): static
    {
        return $this->state(function (array $attributes) {
            $schoolClass = SchoolClass::factory()->create();

            return [
                'estado' => EnrollmentStatus::Activa,
                'academic_year_id' => $schoolClass->academic_year_id,
                'school_class_id' => $schoolClass->id,
            ];
        });
    }

    public function confirmed(): static
    {
        return $this->state(fn (array $attributes) => [
            'tipo' => EnrollmentType::Confirmacao,
        ]);
    }
}
