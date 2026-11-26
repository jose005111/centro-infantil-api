<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Enums\FeeCategory;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

final class CancelPayment
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly ApplyLateFeesToItem $applyLateFeesToItem,
        private readonly RebuildInvoiceStatus $rebuildInvoiceStatus
    ) {}

    public function execute(Payment $payment, string $motivo, User $actor): void
    {
        Gate::authorize('cancel', $payment);

        DB::transaction(function () use ($payment, $motivo, $actor): void {
            $target = Payment::query()->whereKey($payment->getKey())->lockForUpdate()->firstOrFail();

            if ($target->estado === PaymentStatus::Anulado) {
                abort(409, 'O pagamento ja esta anulado.');
            }

            $invoiceIds = $target->allocations()->pluck('invoice_id');
            $anteriores = [
                'estado' => $target->estado->value,
                'alocacoes' => $target->allocations()->pluck('valor')->map(
                    fn (mixed $valor): string => MoneyCalculator::format((string) $valor)
                )->all(),
            ];

            PaymentAllocation::query()->where('payment_id', $target->getKey())->delete();

            $target->forceFill([
                'estado' => PaymentStatus::Anulado,
                'cancelled_by' => $actor->getKey(),
                'anulado_em' => now('Africa/Luanda'),
                'motivo_anulacao' => $motivo,
            ])->save();

            foreach ($invoiceIds as $invoiceId) {
                $invoice = Invoice::query()->whereKey($invoiceId)->lockForUpdate()->firstOrFail();

                if ($invoice->estado === InvoiceStatus::Anulada) {
                    continue;
                }

                $this->rebuildInvoiceStatus->execute($invoice);

                $itensPropina = InvoiceItem::query()
                    ->where('invoice_id', $invoice->getKey())
                    ->whereHas('feeType', function (Builder $feeTypeQuery): void {
                        $feeTypeQuery->where('categoria', FeeCategory::Propina->value);
                    })
                    ->whereNull('multa_aplicada_em')
                    ->get();

                foreach ($itensPropina as $item) {
                    $this->applyLateFeesToItem->execute($item, $actor);
                }

                $invoice->refresh();
                $this->rebuildInvoiceStatus->execute($invoice);
                $pago = $this->paidTotal($invoice);

                if (MoneyCalculator::isGreaterThan($pago, MoneyCalculator::format((string) $invoice->total))) {
                    abort(409, sprintf(
                        'As alocacoes restantes da factura %s excedem o total. Ajuste os valores antes de anular.',
                        $invoice->numero
                    ));
                }
            }

            $this->recordAudit->execute('pagamento.anulado', $target, $anteriores, [
                'estado' => PaymentStatus::Anulado->value,
                'motivo_anulacao' => $motivo,
            ], $actor);
        }, 3);
    }

    private function paidTotal(Invoice $invoice): string
    {
        $valores = PaymentAllocation::query()
            ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
            ->where('payment_allocations.invoice_id', $invoice->getKey())
            ->where('payments.estado', PaymentStatus::Confirmado->value)
            ->pluck('payment_allocations.valor');

        return $this->sumValues($valores);
    }

    private function sumValues(Collection $values): string
    {
        return $values->reduce(
            fn (string $carry, mixed $value): string => MoneyCalculator::add($carry, (string) $value),
            '0.00'
        );
    }
}
