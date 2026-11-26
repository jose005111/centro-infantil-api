<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Receipt> */
class ReceiptFactory extends Factory
{
    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'numero' => 'R'.fake()->unique()->numerify('######'),
            'emitido_em' => now(),
            'issued_by' => User::factory(),
        ];
    }
}
