<?php

namespace App\Actions\Grading;

use App\Actions\Audit\RecordAudit;
use App\Models\GradingScale;
use App\Models\GradingScaleLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteGradingScaleLevel
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(GradingScaleLevel $gradingScaleLevel, User $actor): void
    {
        DB::transaction(function () use ($gradingScaleLevel, $actor): void {
            $nivel = GradingScaleLevel::query()
                ->whereKey($gradingScaleLevel->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $escala = GradingScale::query()
                ->whereKey($nivel->grading_scale_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($escala->assessments()->exists()) {
                abort(409, 'A escala ja foi usada e nao pode ser alterada; crie outra.');
            }

            $this->recordAudit->execute('nivel.removido', $nivel, [
                'id' => $nivel->getKey(),
                'grading_scale_id' => $nivel->grading_scale_id,
                'designacao' => $nivel->designacao,
                'valor_minimo' => $nivel->valor_minimo,
                'valor_maximo' => $nivel->valor_maximo,
            ], [], $actor);

            $nivel->delete();
        }, 3);
    }
}
