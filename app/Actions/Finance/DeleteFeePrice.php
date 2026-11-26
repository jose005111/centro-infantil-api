<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Models\FeePrice;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

final class DeleteFeePrice
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(FeePrice $feePrice, User $actor): void
    {
        DB::transaction(function () use ($feePrice, $actor): void {
            $target = FeePrice::query()->whereKey($feePrice->getKey())->lockForUpdate()->firstOrFail();

            $itensRelacionados = InvoiceItem::query()
                ->where('fee_type_id', $target->fee_type_id)
                ->where('valor_unitario', MoneyCalculator::format((string) $target->valor))
                ->whereHas('invoice', function (Builder $invoiceQuery) use ($target): void {
                    $invoiceQuery->whereHas('enrollment', function (Builder $enrollmentQuery) use ($target): void {
                        $enrollmentQuery->where('academic_year_id', $target->academic_year_id);
                    });
                });

            if ($target->grade_level_id !== null) {
                $itensRelacionados->whereHas('invoice.enrollment.schoolClass', function (Builder $schoolClassQuery) use ($target): void {
                    $schoolClassQuery->where('grade_level_id', $target->grade_level_id);
                });
            }

            if ($itensRelacionados->exists()) {
                abort(409, 'Nao e possivel remover o preco enquanto houver itens de factura associados.');
            }

            $this->recordAudit->execute('preco.removido', $target, [
                'fee_type_id' => $target->fee_type_id,
                'academic_year_id' => $target->academic_year_id,
                'grade_level_id' => $target->grade_level_id,
                'valor' => MoneyCalculator::format((string) $target->valor),
            ], [], $actor);

            $target->delete();
        }, 3);
    }
}
