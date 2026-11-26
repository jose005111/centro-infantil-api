<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class DeactivateStudent
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Student $student, User $actor): void
    {
        DB::transaction(function () use ($student, $actor): void {
            $aluno = Student::query()->whereKey($student->getKey())->lockForUpdate()->firstOrFail();

            $this->recordAudit->execute('aluno.desactivado', $aluno, [
                'activo' => true,
            ], [
                'activo' => false,
            ], $actor);

            $aluno->delete();
        }, 3);
    }
}
