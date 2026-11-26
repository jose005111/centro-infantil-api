<?php

namespace Database\Factories;

use App\Enums\LateFeeType;
use App\Models\FeeType;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\LateFeeRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<InvoiceItem>
 */
class InvoiceItemFactory extends Factory
{
    public function definition(): array
    {
        return [
            'invoice_id' => Invoice::factory(),
            'fee_type_id' => FeeType::factory(),
            'late_fee_rule_id' => null,
            'descricao' => 'Propina mensal',
            'mes_referencia' => today('Africa/Luanda')->startOfMonth()->toDateString(),
            'chave_cobranca' => 'COB-'.fake()->unique()->numerify('########'),
            'quantidade' => 1,
            'valor_unitario' => '15000.00',
            'desconto' => '0.00',
            'motivo_desconto' => null,
            'multa' => '0.00',
            'total' => '15000.00',
            'multa_tipo' => null,
            'multa_taxa' => null,
            'multa_aplicada_em' => null,
        ];
    }

    public function comMulta(): static
    {
        return $this->state(fn (array $attributes): array => [
            'late_fee_rule_id' => LateFeeRule::factory()->percentagem(),
            'multa' => '1500.00',
            'total' => '16500.00',
            'multa_tipo' => LateFeeType::Percentagem->value,
            'multa_taxa' => '10.00',
            'multa_aplicada_em' => now('Africa/Luanda'),
        ]);
    }
}
