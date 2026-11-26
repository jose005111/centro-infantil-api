<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\GradeLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteGradeLevel
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(GradeLevel $gradeLevel, User $actor): void
    {
        DB::transaction(function () use ($gradeLevel, $actor): void {
            $classe = GradeLevel::query()->whereKey($gradeLevel->getKey())->lockForUpdate()->firstOrFail();

            if ($classe->schoolClasses()->exists()) {
                abort(409, 'Nao e possivel remover uma classe com turmas.');
            }

            $this->recordAudit->execute('classe.removida', $classe, [
                'nome' => $classe->nome,
                'ordem' => $classe->ordem,
                'activo' => $classe->activo,
            ], [], $actor);

            $classe->delete();
        }, 3);
    }
}
