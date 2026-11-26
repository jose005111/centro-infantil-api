<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Models\FeePrice;
use App\Models\FeeType;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteFeeType
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(FeeType $feeType, User $actor): void
    {
        DB::transaction(function () use ($feeType, $actor): void {
            $target = FeeType::query()->whereKey($feeType->getKey())->lockForUpdate()->firstOrFail();

            if (FeePrice::query()->where('fee_type_id', $target->getKey())->exists()
                || InvoiceItem::query()->where('fee_type_id', $target->getKey())->exists()) {
                abort(409, 'Nao e possivel remover o tipo enquanto houver precos ou itens associados.');
            }

            $this->recordAudit->execute('tipo_emolumento.removido', $target, [
                'nome' => $target->nome,
                'categoria' => $target->categoria->value,
                'e_mensal' => $target->e_mensal,
                'activo' => $target->activo,
            ], [], $actor);

            $target->delete();
        }, 3);
    }
}
