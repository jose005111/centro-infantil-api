<?php

namespace App\Actions\Assessments;

use App\Actions\Audit\RecordAudit;
use App\Models\DevelopmentAssessment;
use App\Models\Enrollment;
use App\Models\EvaluationPeriod;
use App\Models\GradingScale;
use App\Models\GradingScaleLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveDevelopmentAssessment
{
    public function __construct(
        private readonly AssertRecordContext $assertRecordContext,
        private readonly RecordAudit $recordAudit,
    ) {}

    public function execute(array $data, ?DevelopmentAssessment $assessment, User $actor): DevelopmentAssessment
    {
        return DB::transaction(function () use ($data, $assessment, $actor): DevelopmentAssessment {
            $avaliacao = null;
            $anteriores = [];

            if ($assessment !== null) {
                $avaliacao = DevelopmentAssessment::query()
                    ->whereKey($assessment->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $anteriores = [
                    'id' => $avaliacao->getKey(),
                    'enrollment_id' => $avaliacao->enrollment_id,
                    'development_area_id' => $avaliacao->development_area_id,
                    'evaluation_period_id' => $avaliacao->evaluation_period_id,
                    'grading_scale_id' => $avaliacao->grading_scale_id,
                    'grading_scale_level_id' => $avaliacao->grading_scale_level_id,
                    'valor' => $avaliacao->valor,
                    'data_avaliacao' => $avaliacao->data_avaliacao->toDateString(),
                ];
            }

            $enrollmentId = (int) ($data['enrollment_id'] ?? ($avaliacao !== null ? $avaliacao->enrollment_id : 0));
            $matricula = Enrollment::query()
                ->whereKey($enrollmentId)
                ->lockForUpdate()
                ->firstOrFail();

            $escala = GradingScale::query()
                ->whereKey((int) ($data['grading_scale_id'] ?? ($avaliacao !== null ? $avaliacao->grading_scale_id : 0)))
                ->lockForUpdate()
                ->firstOrFail();

            $periodo = EvaluationPeriod::query()
                ->whereKey((int) ($data['evaluation_period_id'] ?? ($avaliacao !== null ? $avaliacao->evaluation_period_id : 0)))
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $escala->academic_year_id !== (int) $matricula->academic_year_id
                || (int) $periodo->academic_year_id !== (int) $matricula->academic_year_id
            ) {
                abort(409, 'A escala e o periodo devem pertencer ao ano lectivo da matricula.');
            }

            $valor = (int) ($data['valor'] ?? ($avaliacao !== null ? $avaliacao->valor : 0));
            $dataAvaliacao = (string) ($data['data_avaliacao'] ?? ($avaliacao !== null ? $avaliacao->data_avaliacao->toDateString() : ''));

            $nivel = GradingScaleLevel::query()
                ->where('grading_scale_id', $escala->getKey())
                ->where('valor_minimo', '<=', $valor)
                ->where('valor_maximo', '>=', $valor)
                ->first();

            if ($nivel === null) {
                abort(409, 'O valor esta fora da escala indicada.');
            }

            $this->assertRecordContext->execute($matricula, $dataAvaliacao, $actor);

            $developmentAreaId = (int) ($data['development_area_id'] ?? ($avaliacao !== null ? $avaliacao->development_area_id : 0));

            if ($avaliacao === null) {
                $avaliacao = DevelopmentAssessment::query()
                    ->where('enrollment_id', $enrollmentId)
                    ->where('development_area_id', $developmentAreaId)
                    ->where('evaluation_period_id', $periodo->getKey())
                    ->lockForUpdate()
                    ->first();
            }

            $atributos = [
                'enrollment_id' => $enrollmentId,
                'development_area_id' => $developmentAreaId,
                'evaluation_period_id' => $periodo->getKey(),
                'grading_scale_id' => $escala->getKey(),
                'grading_scale_level_id' => $nivel->getKey(),
                'valor' => $valor,
                'data_avaliacao' => $dataAvaliacao,
                'recorded_by' => $actor->getKey(),
            ];

            if (array_key_exists('observacao', $data)) {
                $atributos['observacao'] = $data['observacao'];
            } elseif ($avaliacao === null) {
                $atributos['observacao'] = null;
            }

            if ($avaliacao === null) {
                $avaliacao = DevelopmentAssessment::query()->create($atributos);
            } else {
                $avaliacao->update($atributos);
            }

            $this->recordAudit->execute('avaliacao.guardada', $avaliacao, $anteriores, [
                'id' => $avaliacao->getKey(),
                'enrollment_id' => $avaliacao->enrollment_id,
                'development_area_id' => $avaliacao->development_area_id,
                'evaluation_period_id' => $avaliacao->evaluation_period_id,
                'grading_scale_id' => $avaliacao->grading_scale_id,
                'grading_scale_level_id' => $nivel->getKey(),
                'valor' => $avaliacao->valor,
                'data_avaliacao' => $avaliacao->data_avaliacao->toDateString(),
            ], $actor);

            return $avaliacao;
        }, 3);
    }
}
