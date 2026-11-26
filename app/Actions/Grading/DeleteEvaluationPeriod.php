<?php

namespace App\Actions\Grading;

use App\Actions\Audit\RecordAudit;
use App\Models\AcademicYear;
use App\Models\EvaluationPeriod;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteEvaluationPeriod
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(EvaluationPeriod $evaluationPeriod, User $actor): void
    {
        DB::transaction(function () use ($evaluationPeriod, $actor): void {
            $periodo = EvaluationPeriod::query()
                ->whereKey($evaluationPeriod->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            AcademicYear::query()
                ->whereKey($periodo->academic_year_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($periodo->assessments()->exists()) {
                abort(409, 'Nao e possivel remover um periodo com avaliacoes.');
            }

            $this->recordAudit->execute('periodo.removido', $periodo, [
                'id' => $periodo->getKey(),
                'academic_year_id' => $periodo->academic_year_id,
                'nome' => $periodo->nome,
                'ordem' => $periodo->ordem,
                'data_inicio' => $periodo->data_inicio->toDateString(),
                'data_fim' => $periodo->data_fim->toDateString(),
            ], [], $actor);

            $periodo->delete();
        }, 3);
    }
}
