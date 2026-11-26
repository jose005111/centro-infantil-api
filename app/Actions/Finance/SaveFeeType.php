<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Models\FeeType;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveFeeType
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor, ?FeeType $feeType = null): FeeType
    {
        return DB::transaction(function () use ($data, $actor, $feeType): FeeType {
            $anteriores = [];

            if ($feeType === null) {
                $target = FeeType::query()->create($data);
                $accao = 'tipo_emolumento.criado';
            } else {
                $target = FeeType::query()->whereKey($feeType->getKey())->lockForUpdate()->firstOrFail();
                $anteriores = [
                    'nome' => $target->nome,
                    'categoria' => $target->categoria->value,
                    'e_mensal' => $target->e_mensal,
                    'activo' => $target->activo,
                ];
                $target->update($data);
                $accao = 'tipo_emolumento.actualizado';
            }

            $this->recordAudit->execute($accao, $target, $anteriores, [
                'nome' => $target->nome,
                'categoria' => $target->categoria->value,
                'e_mensal' => $target->e_mensal,
                'activo' => $target->activo,
            ], $actor);

            return $target;
        }, 3);
    }
}
