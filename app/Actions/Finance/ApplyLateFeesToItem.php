<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Enums\FeeCategory;
use App\Enums\InvoiceStatus;
use App\Enums\LateFeeType;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

final class ApplyLateFeesToItem
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly ResolveLateFeeRule $resolveLateFeeRule,
        private readonly RebuildInvoiceStatus $rebuildInvoiceStatus
    ) {}

    public function execute(InvoiceItem $invoiceItem, ?User $actor = null): bool
    {
        return DB::transaction(function () use ($invoiceItem, $actor): bool {
            $item = InvoiceItem::query()
                ->whereKey($invoiceItem->getKey())
                ->with([
                    'feeType',
                    'invoice.enrollment.academicYear',
                    'invoice.enrollment.schoolClass.gradeLevel',
                ])
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->multa_aplicada_em !== null || $item->feeType?->categoria !== FeeCategory::Propina) {
                return false;
            }

            $invoice = $item->invoice;

            if ($invoice === null || $invoice->estado === InvoiceStatus::Anulada) {
                return false;
            }

            $academicYear = $invoice->enrollment?->academicYear;

            if ($academicYear === null) {
                return false;
            }

            $rule = $this->resolveLateFeeRule->execute(
                $academicYear,
                $invoice->enrollment->schoolClass?->gradeLevel
            );

            if ($rule === null) {
                return false;
            }

            $limite = Carbon::parse($invoice->data_vencimento, 'Africa/Luanda')
                ->startOfDay()
                ->addDays($rule->dias_tolerancia);

            if (! $limite->lt(now('Africa/Luanda')->startOfDay())) {
                return false;
            }

            $base = MoneyCalculator::subtract(
                MoneyCalculator::multiply((string) $item->valor_unitario, (string) $item->quantidade),
                (string) $item->desconto
            );
            $saldoAteVencimento = MoneyCalculator::subtract($base, $this->paidBeforeDeadline($invoice, $limite));

            if (! MoneyCalculator::isPositive($saldoAteVencimento)) {
                return false;
            }

            $multa = $rule->tipo === LateFeeType::Percentagem
                ? MoneyCalculator::roundHalfUp(bcdiv(bcmul($saldoAteVencimento, (string) $rule->valor, 8), '100', 8))
                : MoneyCalculator::roundHalfUp((string) $rule->valor);
            $total = MoneyCalculator::add($base, $multa);
            $aplicadaEm = now('Africa/Luanda');

            $item->forceFill([
                'late_fee_rule_id' => $rule->getKey(),
                'multa' => $multa,
                'multa_tipo' => $rule->tipo->value,
                'multa_taxa' => MoneyCalculator::format((string) $rule->valor),
                'multa_aplicada_em' => $aplicadaEm,
                'total' => $total,
            ])->save();

            $this->rebuildInvoiceStatus->execute($invoice->refresh());

            $this->recordAudit->execute('multa.aplicada', $item, [
                'multa' => MoneyCalculator::format((string) $item->getOriginal('multa')),
                'total' => MoneyCalculator::format((string) $item->getOriginal('total')),
            ], [
                'multa' => $multa,
                'multa_tipo' => $rule->tipo->value,
                'multa_taxa' => MoneyCalculator::format((string) $rule->valor),
                'multa_aplicada_em' => $aplicadaEm->toIso8601String(),
                'total' => $total,
            ], $actor);

            return true;
        }, 3);
    }

    private function paidBeforeDeadline(Invoice $invoice, Carbon $limite): string
    {
        $valores = PaymentAllocation::query()
            ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
            ->where('payment_allocations.invoice_id', $invoice->getKey())
            ->where('payments.estado', PaymentStatus::Confirmado->value)
            ->whereDate('payments.data_pagamento', '<=', $limite->toDateString())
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
