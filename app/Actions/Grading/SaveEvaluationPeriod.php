<?php

namespace App\Actions\Grading;

use App\Actions\Audit\RecordAudit;
use App\Models\AcademicYear;
use App\Models\EvaluationPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveEvaluationPeriod
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, ?EvaluationPeriod $evaluationPeriod, User $actor): EvaluationPeriod
    {
        return DB::transaction(function () use ($data, $evaluationPeriod, $actor): EvaluationPeriod {
            $periodo = null;
            $anteriores = [];

            if ($evaluationPeriod !== null) {
                $periodo = EvaluationPeriod::query()
                    ->whereKey($evaluationPeriod->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $anteriores = [
                    'id' => $periodo->getKey(),
                    'academic_year_id' => $periodo->academic_year_id,
                    'nome' => $periodo->nome,
                    'ordem' => $periodo->ordem,
                    'data_inicio' => $periodo->data_inicio->toDateString(),
                    'data_fim' => $periodo->data_fim->toDateString(),
                ];
            }

            $academicYearId = (int) ($data['academic_year_id'] ?? ($periodo !== null ? $periodo->academic_year_id : 0));
            $ano = AcademicYear::query()
                ->whereKey($academicYearId)
                ->lockForUpdate()
                ->firstOrFail();

            $dataInicio = (string) ($data['data_inicio'] ?? ($periodo !== null ? $periodo->data_inicio->toDateString() : ''));
            $dataFim = (string) ($data['data_fim'] ?? ($periodo !== null ? $periodo->data_fim->toDateString() : ''));

            if (
                $dataInicio === ''
                || $dataFim === ''
                || $dataInicio > $dataFim
                || $dataInicio < $ano->data_inicio->toDateString()
                || $dataFim > $ano->data_fim->toDateString()
            ) {
                abort(409, 'O periodo deve estar dentro do ano lectivo.');
            }

            $ordem = (int) ($data['ordem'] ?? ($periodo !== null ? $periodo->ordem : 0));
            $outrosPeriodos = EvaluationPeriod::query()
                ->where('academic_year_id', $academicYearId)
                ->where('ordem', $ordem)
                ->lockForUpdate();

            if ($periodo !== null) {
                $outrosPeriodos->whereKeyNot($periodo->getKey());
            }

            if ($outrosPeriodos->exists()) {
                abort(409, 'Ja existe periodo com esta ordem no ano lectivo.');
            }

            $sobreposicao = EvaluationPeriod::query()
                ->where('academic_year_id', $academicYearId)
                ->where('data_inicio', '<=', $dataFim)
                ->where('data_fim', '>=', $dataInicio)
                ->lockForUpdate();

            if ($periodo !== null) {
                $sobreposicao->whereKeyNot($periodo->getKey());
            }

            if ($sobreposicao->exists()) {
                abort(409, 'O periodo sobrepoe-se a outro periodo do mesmo ano lectivo.');
            }

            $atributos = [
                'academic_year_id' => $academicYearId,
                'nome' => (string) ($data['nome'] ?? ($periodo !== null ? $periodo->nome : '')),
                'ordem' => $ordem,
                'data_inicio' => $dataInicio,
                'data_fim' => $dataFim,
            ];

            if ($periodo === null) {
                $periodo = EvaluationPeriod::query()->create($atributos);
            } else {
                $periodo->update($atributos);
            }

            $this->recordAudit->execute('periodo.guardado', $periodo, $anteriores, [
                'id' => $periodo->getKey(),
                'academic_year_id' => $periodo->academic_year_id,
                'nome' => $periodo->nome,
                'ordem' => $periodo->ordem,
                'data_inicio' => $periodo->data_inicio->toDateString(),
                'data_fim' => $periodo->data_fim->toDateString(),
            ], $actor);

            return $periodo;
        }, 3);
    }
}
