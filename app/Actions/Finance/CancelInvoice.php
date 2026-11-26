<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CancelInvoice
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Invoice $invoice, string $motivo, User $actor): void
    {
        DB::transaction(function () use ($invoice, $motivo, $actor): void {
            $target = Invoice::query()->whereKey($invoice->getKey())->lockForUpdate()->firstOrFail();

            if ($target->estado === InvoiceStatus::Anulada) {
                abort(409, 'A factura ja esta anulada.');
            }

            $temPagamentos = PaymentAllocation::query()
                ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
                ->where('payment_allocations.invoice_id', $target->getKey())
                ->where('payments.estado', PaymentStatus::Confirmado->value)
                ->exists();

            if ($temPagamentos) {
                abort(409, 'Nao e possivel anular a factura enquanto houver pagamentos confirmados alocados.');
            }

            $anteriores = [
                'estado' => $target->estado->value,
                'total' => MoneyCalculator::format((string) $target->total),
            ];

            $target->forceFill([
                'estado' => InvoiceStatus::Anulada,
                'cancelled_by' => $actor->getKey(),
                'anulada_em' => now('Africa/Luanda'),
                'motivo_anulacao' => $motivo,
            ])->save();

            InvoiceItem::query()
                ->where('invoice_id', $target->getKey())
                ->update(['chave_cobranca' => null]);

            $this->recordAudit->execute('factura.anulada', $target, $anteriores, [
                'estado' => InvoiceStatus::Anulada->value,
                'motivo_anulacao' => $motivo,
            ], $actor);
        }, 3);
    }
}
