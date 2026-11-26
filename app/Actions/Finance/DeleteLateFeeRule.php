<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Models\InvoiceItem;
use App\Models\LateFeeRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteLateFeeRule
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(LateFeeRule $lateFeeRule, User $actor): void
    {
        DB::transaction(function () use ($lateFeeRule, $actor): void {
            $target = LateFeeRule::query()->whereKey($lateFeeRule->getKey())->lockForUpdate()->firstOrFail();

            if (InvoiceItem::query()->where('late_fee_rule_id', $target->getKey())->exists()) {
                abort(409, 'Nao e possivel remover a regra enquanto houver itens de factura associados.');
            }

            $this->recordAudit->execute('regra_multa.removida', $target, [
                'academic_year_id' => $target->academic_year_id,
                'grade_level_id' => $target->grade_level_id,
                'tipo' => $target->tipo->value,
                'valor' => MoneyCalculator::format((string) $target->valor),
                'dias_tolerancia' => $target->dias_tolerancia,
                'activo' => $target->activo,
            ], [], $actor);

            $target->delete();
        }, 3);
    }
}
