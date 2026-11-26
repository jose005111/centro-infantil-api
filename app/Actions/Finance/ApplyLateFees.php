<?php

namespace App\Actions\Finance;

use App\Enums\FeeCategory;
use App\Enums\InvoiceStatus;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

final class ApplyLateFees
{
    public function __construct(private readonly ApplyLateFeesToItem $applyLateFeesToItem) {}

    public function execute(?int $academicYearId = null, ?User $actor = null): array
    {
        $query = InvoiceItem::query()
            ->whereNull('multa_aplicada_em')
            ->whereHas('feeType', function (Builder $feeTypeQuery): void {
                $feeTypeQuery->where('categoria', FeeCategory::Propina->value);
            })
            ->whereHas('invoice', function (Builder $invoiceQuery): void {
                $invoiceQuery->where('estado', '!=', InvoiceStatus::Anulada->value);
            });

        if ($academicYearId !== null) {
            $query->whereHas('invoice.enrollment', function (Builder $enrollmentQuery) use ($academicYearId): void {
                $enrollmentQuery->where('academic_year_id', $academicYearId);
            });
        }

        $processadas = 0;
        $aplicadas = 0;

        $query->chunkById(100, function (Collection $itens) use ($actor, &$processadas, &$aplicadas): void {
            foreach ($itens as $item) {
                $processadas++;

                if ($this->applyLateFeesToItem->execute($item, $actor)) {
                    $aplicadas++;
                }
            }
        });

        return ['processadas' => $processadas, 'aplicadas' => $aplicadas];
    }
}
