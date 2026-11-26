<?php

namespace Database\Factories;

use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InvoiceItem> */
class InvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'fee_type_id' => FeeType::factory(),
            'descricao' => fake()->sentence(3),
            'mes_referencia' => null,
            'chave_cobranca' => 'C'.fake()->unique()->numerify('######'),
            'quantidade' => 1,
            'valor_unitario' => fake()->randomFloat(2, 1000, 20000),
            'desconto' => 0,
            'multa' => 0,
            'total' => fn (array $attributes) => ($attributes['quantidade'] * $attributes['valor_unitario']) - $attributes['desconto'] + $attributes['multa'],
        ];
    }

    public function monthly(): static
    {
        return $this->state(fn (array $attributes) => [
            'mes_referencia' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-01'),
        ]);
    }
}
