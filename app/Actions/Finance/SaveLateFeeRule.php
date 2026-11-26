<?php

namespace App\Actions\Finance;

use App\Actions\Audit\RecordAudit;
use App\Models\LateFeeRule;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class SaveLateFeeRule
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor, ?LateFeeRule $lateFeeRule = null): LateFeeRule
    {
        return DB::transaction(function () use ($data, $actor, $lateFeeRule): LateFeeRule {
            $academicYearId = (int) ($data['academic_year_id'] ?? $lateFeeRule->academic_year_id ?? 0);
            $gradeLevelId = array_key_exists('grade_level_id', $data)
                ? $data['grade_level_id']
                : $lateFeeRule?->grade_level_id;

            $duplicado = LateFeeRule::query()
                ->where('academic_year_id', $academicYearId)
                ->lockForUpdate();

            if ($gradeLevelId === null) {
                $duplicado->whereNull('grade_level_id');
            } else {
                $duplicado->where('grade_level_id', $gradeLevelId);
            }

            if ($lateFeeRule !== null) {
                $duplicado->whereKeyNot($lateFeeRule->getKey());
            }

            if ($duplicado->exists()) {
                throw ValidationException::withMessages([
                    'grade_level_id' => 'Ja existe regra de multa para este ano e classe.',
                ]);
            }

            $anteriores = [];

            if ($lateFeeRule === null) {
                $target = LateFeeRule::query()->create($data);
                $accao = 'regra_multa.criada';
            } else {
                $target = LateFeeRule::query()->whereKey($lateFeeRule->getKey())->lockForUpdate()->firstOrFail();
                $anteriores = [
                    'academic_year_id' => $target->academic_year_id,
                    'grade_level_id' => $target->grade_level_id,
                    'tipo' => $target->tipo->value,
                    'valor' => MoneyCalculator::format((string) $target->valor),
                    'dias_tolerancia' => $target->dias_tolerancia,
                    'activo' => $target->activo,
                ];
                $target->update($data);
                $accao = 'regra_multa.actualizada';
            }

            $this->recordAudit->execute($accao, $target, $anteriores, [
                'academic_year_id' => $target->academic_year_id,
                'grade_level_id' => $target->grade_level_id,
                'tipo' => $target->tipo->value,
                'valor' => MoneyCalculator::format((string) $target->valor),
                'dias_tolerancia' => $target->dias_tolerancia,
                'activo' => $target->activo,
            ], $actor);

            return $target;
        }, 3);
    }
}
