<?php

namespace App\Actions\AcademicRecords;

use App\Actions\Audit\RecordAudit;
use App\Models\AcademicRecord;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveAcademicRecord
{
    private const CAMPOS_AUDITAVEIS = ['observacoes_gerais', 'parecer_final'];

    private const CAMPOS_FICHA = ['necessidades_especiais', 'observacoes_gerais', 'parecer_final'];

    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Enrollment $enrollment, array $data, User $actor): AcademicRecord
    {
        return DB::transaction(function () use ($enrollment, $data, $actor): AcademicRecord {
            $matricula = Enrollment::query()->whereKey($enrollment->getKey())->lockForUpdate()->firstOrFail();
            $registo = AcademicRecord::query()
                ->where('enrollment_id', $matricula->getKey())
                ->lockForUpdate()
                ->first();

            $anteriores = [];

            if ($registo !== null) {
                $anteriores = [
                    'enrollment_id' => $registo->enrollment_id,
                    'updated_by' => $registo->updated_by,
                ];

                foreach (self::CAMPOS_AUDITAVEIS as $campo) {
                    $anteriores[$campo] = $registo->{$campo};
                }
            }

            $atributos = ['updated_by' => $actor->getKey()];

            foreach (self::CAMPOS_FICHA as $campo) {
                if ($registo === null || array_key_exists($campo, $data)) {
                    $atributos[$campo] = $data[$campo] ?? null;
                }
            }

            if ($registo === null) {
                $registo = AcademicRecord::query()->create(array_merge([
                    'enrollment_id' => $matricula->getKey(),
                ], $atributos));
            } else {
                $registo->update($atributos);
            }

            $novos = [
                'enrollment_id' => $registo->enrollment_id,
                'updated_by' => $registo->updated_by,
            ];

            foreach (self::CAMPOS_AUDITAVEIS as $campo) {
                $novos[$campo] = $registo->{$campo};
            }

            $this->recordAudit->execute('ficha_academica.guardada', $registo, $anteriores, $novos, $actor);

            return $registo;
        }, 3);
    }
}
