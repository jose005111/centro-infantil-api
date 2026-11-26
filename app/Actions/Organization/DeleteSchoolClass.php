<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteSchoolClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(SchoolClass $schoolClass, User $actor): void
    {
        DB::transaction(function () use ($schoolClass, $actor): void {
            $turma = SchoolClass::query()->whereKey($schoolClass->getKey())->lockForUpdate()->firstOrFail();

            if ($turma->enrollments()->exists()) {
                abort(409, 'Nao e possivel remover uma turma com matriculas.');
            }

            $this->recordAudit->execute('turma.removida', $turma, [
                'nome' => $turma->nome,
                'academic_year_id' => $turma->academic_year_id,
                'grade_level_id' => $turma->grade_level_id,
                'turno' => $turma->turno->value,
                'capacidade' => $turma->capacidade,
            ], [], $actor);

            $turma->delete();
        }, 3);
    }
}
