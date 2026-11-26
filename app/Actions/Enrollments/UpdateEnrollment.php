<?php

namespace App\Actions\Enrollments;

use App\Actions\Audit\RecordAudit;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateEnrollment
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Enrollment $enrollment, array $data, User $actor): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $data, $actor): Enrollment {
            $matricula = Enrollment::query()->whereKey($enrollment->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'tipo' => $matricula->tipo->value,
                'data_matricula' => $matricula->data_matricula,
                'observacoes' => $matricula->observacoes,
            ];

            $matricula->update($data);
            $matricula->refresh();

            $this->recordAudit->execute('matricula.actualizada', $matricula, $anteriores, [
                'tipo' => $matricula->tipo->value,
                'data_matricula' => $matricula->data_matricula,
                'observacoes' => $matricula->observacoes,
            ], $actor);

            return $matricula;
        }, 3);
    }
}
