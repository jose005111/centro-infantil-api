<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteAcademicYear
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(AcademicYear $academicYear, User $actor): void
    {
        DB::transaction(function () use ($academicYear, $actor): void {
            $ano = AcademicYear::query()->whereKey($academicYear->getKey())->lockForUpdate()->firstOrFail();

            if ($ano->schoolClasses()->exists() || $ano->enrollments()->exists()) {
                abort(409, 'Nao e possivel remover um ano lectivo com turmas ou matriculas.');
            }

            $this->recordAudit->execute('ano_lectivo.removido', $ano, [
                'nome' => $ano->nome,
                'data_inicio' => $ano->data_inicio,
                'data_fim' => $ano->data_fim,
                'activo' => $ano->activo,
            ], [], $actor);

            $ano->delete();
        }, 3);
    }
}
