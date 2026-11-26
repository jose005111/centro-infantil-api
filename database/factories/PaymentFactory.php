<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guardian_id' => Guardian::factory(),
            'data_pagamento' => today('Africa/Luanda')->toDateString(),
            'valor' => '15000.00',
            'metodo' => PaymentMethod::Numerario->value,
            'referencia' => 'PAG-'.fake()->unique()->numerify('########'),
            'comprovativo_caminho' => null,
            'estado' => PaymentStatus::Confirmado->value,
            'received_by' => User::factory(),
            'cancelled_by' => null,
            'anulado_em' => null,
            'motivo_anulacao' => null,
        ];
    }

    public function anulado(): static
    {
        return $this->state(fn (array $attributes): array => [
            'estado' => PaymentStatus::Anulado->value,
            'cancelled_by' => User::factory(),
            'anulado_em' => now('Africa/Luanda'),
            'motivo_anulacao' => 'Pagamento registado por engano.',
        ]);
    }
}
