<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Models\FeePrice;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveFeePrice
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor, ?FeePrice $feePrice = null): FeePrice
    {
        return DB::transaction(function () use ($data, $actor, $feePrice): FeePrice {
            $feeTypeId = (int) ($data['fee_type_id'] ?? $feePrice->fee_type_id ?? 0);
            $academicYearId = (int) ($data['academic_year_id'] ?? $feePrice->academic_year_id ?? 0);
            $gradeLevelId = array_key_exists('grade_level_id', $data)
                ? $data['grade_level_id']
                : $feePrice?->grade_level_id;

            $duplicado = FeePrice::query()
                ->where('fee_type_id', $feeTypeId)
                ->where('academic_year_id', $academicYearId)
                ->lockForUpdate();

            if ($gradeLevelId === null) {
                $duplicado->whereNull('grade_level_id');
            } else {
                $duplicado->where('grade_level_id', $gradeLevelId);
            }

            if ($feePrice !== null) {
                $duplicado->whereKeyNot($feePrice->getKey());
            }

            if ($duplicado->exists()) {
                throw ValidationException::withMessages([
                    'grade_level_id' => 'Ja existe preco para este tipo, ano e classe.',
                ]);
            }

            $anteriores = [];

            if ($feePrice === null) {
                $target = FeePrice::query()->create($data);
                $accao = 'preco.criado';
            } else {
                $target = FeePrice::query()->whereKey($feePrice->getKey())->lockForUpdate()->firstOrFail();
                $anteriores = [
                    'fee_type_id' => $target->fee_type_id,
                    'academic_year_id' => $target->academic_year_id,
                    'grade_level_id' => $target->grade_level_id,
                    'valor' => MoneyCalculator::format((string) $target->valor),
                ];
                $target->update($data);
                $accao = 'preco.actualizado';
            }

            $this->recordAudit->execute($accao, $target, $anteriores, [
                'fee_type_id' => $target->fee_type_id,
                'academic_year_id' => $target->academic_year_id,
                'grade_level_id' => $target->grade_level_id,
                'valor' => MoneyCalculator::format((string) $target->valor),
            ], $actor);

            return $target;
        }, 3);
    }
}
