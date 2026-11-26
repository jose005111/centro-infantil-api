<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Invoice> */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'numero' => 'F'.fake()->unique()->numerify('######'),
            'student_id' => Student::factory(),
            'enrollment_id' => null,
            'guardian_id' => Guardian::factory(),
            'data_emissao' => fake()->date(),
            'data_vencimento' => fake()->date(),
            'total' => fake()->randomFloat(2, 5000, 100000),
            'estado' => InvoiceStatus::Emitida,
            'issued_by' => User::factory(),
            'cancelled_by' => null,
            'anulada_em' => null,
            'motivo_anulacao' => null,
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

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => InvoiceStatus::Paga,
        ]);
    }

    public function cancelled(User $cancelledBy): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => InvoiceStatus::Anulada,
            'cancelled_by' => $cancelledBy->id,
            'anulada_em' => now(),
            'motivo_anulacao' => fake()->sentence(),
        ]);
    }
}
