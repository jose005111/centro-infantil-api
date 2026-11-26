<?php

namespace Database\Factories;

use App\Enums\InvoiceStatus;
use App\Models\Enrollment;
use App\Models\Guardian;
use App\Models\Invoice;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Invoice>
 */
class InvoiceFactory extends Factory
{
    public function definition(): array
    {
        $dataEmissao = today('Africa/Luanda');

        return [
            'numero' => 'FAT-'.fake()->unique()->numerify('######'),
            'student_id' => Student::factory(),
            'enrollment_id' => fn (array $attributes) => Enrollment::factory()->state([
                'student_id' => $attributes['student_id'],
            ]),
            'guardian_id' => Guardian::factory(),
            'data_emissao' => $dataEmissao->toDateString(),
            'data_vencimento' => $dataEmissao->copy()->addDays(10)->toDateString(),
            'total' => '15000.00',
            'estado' => InvoiceStatus::Emitida->value,
            'issued_by' => User::factory(),
            'cancelled_by' => null,
            'anulada_em' => null,
            'motivo_anulacao' => null,
        ];
    }

    public function emitida(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => InvoiceStatus::Emitida->value,
            'cancelled_by' => null,
            'anulada_em' => null,
            'motivo_anulacao' => null,
        ]);
    }

    public function paga(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => InvoiceStatus::Paga->value,
            'cancelled_by' => null,
            'anulada_em' => null,
            'motivo_anulacao' => null,
        ]);
    }

    public function anulada(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => InvoiceStatus::Anulada->value,
            'cancelled_by' => User::factory(),
            'anulada_em' => now('Africa/Luanda'),
            'motivo_anulacao' => 'Factura anulada para correcao.',
        ]);
    }
}
