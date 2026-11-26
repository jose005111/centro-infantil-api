<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Enums\InvoiceStatus;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

final class ApplyDiscount
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly RebuildInvoiceStatus $rebuildInvoiceStatus
    ) {}

    public function execute(InvoiceItem $invoiceItem, array $data, User $actor): InvoiceItem
    {
        Gate::authorize('discount', $invoiceItem);

        return DB::transaction(function () use ($invoiceItem, $data, $actor): InvoiceItem {
            $item = InvoiceItem::query()
                ->whereKey($invoiceItem->getKey())
                ->with('invoice')
                ->lockForUpdate()
                ->firstOrFail();

            if ($item->invoice?->estado === InvoiceStatus::Anulada) {
                abort(409, 'Nao e possivel aplicar desconto a uma factura anulada.');
            }

            $maximo = MoneyCalculator::add(
                MoneyCalculator::multiply((string) $item->valor_unitario, (string) $item->quantidade),
                (string) $item->multa
            );
            $desconto = MoneyCalculator::format((string) $data['desconto']);
            $motivo = $data['motivo_desconto'] ?? null;

            if (MoneyCalculator::isGreaterThan($desconto, $maximo)) {
                throw ValidationException::withMessages([
                    'desconto' => 'O desconto nao pode exceder o valor do item com multa.',
                ]);
            }

            if (MoneyCalculator::isPositive($desconto) && blank($motivo)) {
                throw ValidationException::withMessages([
                    'motivo_desconto' => 'O motivo do desconto e obrigatorio.',
                ]);
            }

            $anteriores = [
                'desconto' => MoneyCalculator::format((string) $item->desconto),
                'motivo_desconto' => $item->motivo_desconto,
                'total' => MoneyCalculator::format((string) $item->total),
            ];

            $item->forceFill([
                'desconto' => $desconto,
                'motivo_desconto' => $motivo,
                'total' => MoneyCalculator::subtract($maximo, $desconto),
            ])->save();

            if ($item->invoice !== null) {
                $this->rebuildInvoiceStatus->execute($item->invoice->refresh());
            }

            $this->recordAudit->execute('desconto.aplicado', $item, $anteriores, [
                'desconto' => $desconto,
                'motivo_desconto' => $motivo,
                'total' => MoneyCalculator::format((string) $item->total),
            ], $actor);

            return $item;
        }, 3);
    }
}
