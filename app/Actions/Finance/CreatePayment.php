<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Actions\Documents\NextDocumentNumber;
use App\Enums\FeeCategory;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Payment;
use App\Models\PaymentAllocation;
use App\Models\Receipt;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreatePayment
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly NextDocumentNumber $nextDocumentNumber,
        private readonly ApplyLateFeesToItem $applyLateFeesToItem,
        private readonly RebuildInvoiceStatus $rebuildInvoiceStatus
    ) {}

    public function execute(array $data, User $actor): Payment
    {
        return DB::transaction(function () use ($data, $actor): Payment {
            $valor = MoneyCalculator::format((string) $data['valor']);
            $totalAlocado = $this->sumValues(collect($data['allocations'])->pluck('valor'));

            if (MoneyCalculator::compare($totalAlocado, $valor) !== 0) {
                throw ValidationException::withMessages([
                    'allocations' => 'A soma das alocacoes tem de ser igual ao valor do pagamento.',
                ]);
            }

            $idsAlocados = collect($data['allocations'])->pluck('invoice_id')->map(fn (mixed $id): int => (int) $id);

            if ($idsAlocados->unique()->count() !== $idsAlocados->count()) {
                throw ValidationException::withMessages([
                    'allocations' => 'Nao e possivel alocar duas vezes a mesma factura.',
                ]);
            }

            $invoices = [];

            foreach ($data['allocations'] as $allocationData) {
                $invoice = Invoice::query()
                    ->whereKey($allocationData['invoice_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($invoice->estado === InvoiceStatus::Anulada) {
                    abort(409, 'Nao e possivel alocar pagamento a uma factura anulada.');
                }

                $invoices[$invoice->getKey()] = $invoice;
            }

            $payment = Payment::query()->create([
                'guardian_id' => $data['guardian_id'] ?? null,
                'data_pagamento' => $data['data_pagamento'],
                'valor' => $valor,
                'metodo' => $data['metodo'],
                'referencia' => $data['referencia'] ?? null,
                'comprovativo_caminho' => $data['comprovativo_caminho'] ?? null,
                'estado' => PaymentStatus::Confirmado,
                'received_by' => $actor->getKey(),
            ]);

            $alocacoes = [];

            foreach ($data['allocations'] as $allocationData) {
                $alocacao = PaymentAllocation::query()->create([
                    'payment_id' => $payment->getKey(),
                    'invoice_id' => $allocationData['invoice_id'],
                    'valor' => MoneyCalculator::format((string) $allocationData['valor']),
                ]);

                $alocacoes[] = [
                    'invoice_id' => $alocacao->invoice_id,
                    'valor' => MoneyCalculator::format((string) $alocacao->valor),
                ];
            }

            foreach ($data['allocations'] as $index => $allocationData) {
                $invoice = $invoices[(int) $allocationData['invoice_id']];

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

                $this->rebuildInvoiceStatus->execute($invoice->refresh());

                $saldo = MoneyCalculator::subtract(
                    MoneyCalculator::format((string) $invoice->total),
                    $this->paidTotal($invoice, $payment->getKey())
                );
                $valorAlocado = MoneyCalculator::format((string) $allocationData['valor']);

                if (! MoneyCalculator::isPositive($valorAlocado)
                    || MoneyCalculator::isGreaterThan($valorAlocado, $saldo)) {
                    throw ValidationException::withMessages([
                        sprintf('allocations.%d.valor', $index) => 'O valor alocado excede o saldo da factura.',
                    ]);
                }
            }

            $anoDocumento = Carbon::parse($payment->data_pagamento)->year;
            $receipt = Receipt::query()->create([
                'payment_id' => $payment->getKey(),
                'numero' => $this->nextDocumentNumber->execute($anoDocumento, 'recibo', 'REC'),
                'emitido_em' => now('Africa/Luanda'),
                'issued_by' => $actor->getKey(),
            ]);

            foreach ($invoices as $invoice) {
                $this->rebuildInvoiceStatus->execute($invoice->refresh());
            }

            $this->recordAudit->execute('pagamento.registado', $payment, [], [
                'valor' => $valor,
                'metodo' => $payment->metodo->value,
                'data_pagamento' => $payment->data_pagamento->toDateString(),
                'alocacoes' => $alocacoes,
                'recibo' => $receipt->numero,
            ], $actor);

            return $payment->loadMissing(['allocations.invoice', 'receipt']);
        }, 3);
    }

    private function paidTotal(Invoice $invoice, ?int $excludePaymentId = null): string
    {
        $query = PaymentAllocation::query()
            ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
            ->where('payment_allocations.invoice_id', $invoice->getKey())
            ->where('payments.estado', PaymentStatus::Confirmado->value);

        if ($excludePaymentId !== null) {
            $query->where('payments.id', '!=', $excludePaymentId);
        }

        $valores = $query->pluck('payment_allocations.valor');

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
