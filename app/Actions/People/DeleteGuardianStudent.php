<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\GuardianStudent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeleteGuardianStudent
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(GuardianStudent $guardianStudent, User $actor): void
    {
        DB::transaction(function () use ($guardianStudent, $actor): void {
            $ligacao = GuardianStudent::query()->whereKey($guardianStudent->getKey())->lockForUpdate()->firstOrFail();

            $this->recordAudit->execute('aluno.encarregado_removido', $ligacao, [
                'guardian_id' => $ligacao->guardian_id,
                'student_id' => $ligacao->student_id,
                'parentesco' => $ligacao->parentesco,
            ], [], $actor);

            $ligacao->delete();
        }, 3);
    }
}
