<?php

namespace App\Actions\Finance;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use Illuminate\Support\Collection;

final class RebuildInvoiceStatus
{
    public function execute(Invoice $invoice): Invoice
    {
        if ($invoice->estado === InvoiceStatus::Anulada) {
            return $invoice;
        }

        $total = $this->sumValues($invoice->items()->pluck('total'));
        $pago = $this->sumValues(PaymentAllocation::query()
            ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
            ->where('payment_allocations.invoice_id', $invoice->getKey())
            ->where('payments.estado', PaymentStatus::Confirmado->value)
            ->pluck('payment_allocations.valor'));

        $estado = match (true) {
            MoneyCalculator::compare($pago, '0.00') <= 0 => InvoiceStatus::Emitida,
            MoneyCalculator::compare($pago, $total) >= 0 => InvoiceStatus::Paga,
            default => InvoiceStatus::ParcialmentePaga,
        };

        $invoice->forceFill([
            'total' => MoneyCalculator::format($total),
            'estado' => $estado,
        ])->save();

        return $invoice;
    }

    private function sumValues(Collection $values): string
    {
        return $values->reduce(
            fn (string $carry, mixed $value): string => MoneyCalculator::add($carry, (string) $value),
            '0.00'
        );
    }
}
