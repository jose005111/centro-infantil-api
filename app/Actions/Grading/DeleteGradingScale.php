<?php

namespace App\Actions\Grading;

use App\Actions\Audit\RecordAudit;
use App\Models\GradingScale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteGradingScale
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(GradingScale $gradingScale, User $actor): void
    {
        DB::transaction(function () use ($gradingScale, $actor): void {
            $escala = GradingScale::query()
                ->whereKey($gradingScale->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($escala->assessments()->exists()) {
                abort(409, 'A escala ja foi usada e nao pode ser removida; crie outra.');
            }

            $this->recordAudit->execute('escala.removida', $escala, [
                'academic_year_id' => $escala->academic_year_id,
                'nome' => $escala->nome,
                'valor_minimo' => $escala->valor_minimo,
                'valor_maximo' => $escala->valor_maximo,
                'activo' => $escala->activo,
            ], [], $actor);

            $escala->levels()->delete();
            $escala->delete();
        }, 3);
    }
}
