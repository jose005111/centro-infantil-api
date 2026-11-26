<?php

namespace Database\Factories;

use App\Models\Enrollment;
use App\Models\IssuedDocument;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<IssuedDocument> */
class IssuedDocumentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'numero' => 'D'.fake()->unique()->numerify('######'),
            'tipo' => fake()->randomElement(['certificado', 'declaracao', 'historico']),
            'student_id' => Student::factory(),
            'enrollment_id' => null,
            'emitido_em' => now(),
            'dados' => ['conteudo' => fake()->paragraph()],
            'issued_by' => User::factory(),
        ];
    }

    public function linkedToEnrollment(): static
    {
        return $this->state(function (array $attributes) {
            $enrollment = Enrollment::factory()->create();

            return [
                'student_id' => $enrollment->student_id,
                'enrollment_id' => $enrollment->id,
            ];
        });
    }
}
