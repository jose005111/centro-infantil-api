<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Guardian;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Payment> */
class PaymentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'guardian_id' => Guardian::factory(),
            'data_pagamento' => fake()->date(),
            'valor' => fake()->randomFloat(2, 5000, 100000),
            'metodo' => PaymentMethod::Numerario,
            'referencia' => fake()->optional()->numerify('REF-######'),
            'comprovativo_caminho' => null,
            'estado' => PaymentStatus::Confirmado,
            'received_by' => User::factory(),
            'cancelled_by' => null,
            'anulado_em' => null,
            'motivo_anulacao' => null,
        ];
    }

    public function cancelled(User $cancelledBy): static
    {
        return $this->state(fn (array $attributes) => [
            'estado' => PaymentStatus::Anulado,
            'cancelled_by' => $cancelledBy->id,
            'anulado_em' => now(),
            'motivo_anulacao' => fake()->sentence(),
        ]);
    }
}
