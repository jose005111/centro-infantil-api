<?php

namespace App\Actions\Enrollments;

use App\Actions\Audit\RecordAudit;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CancelEnrollment
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Enrollment $enrollment, User $actor): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $actor): Enrollment {
            $matricula = Enrollment::query()->whereKey($enrollment->getKey())->lockForUpdate()->firstOrFail();
            $estadoAnterior = $matricula->estado;

            $dataFim = today()->toDateString();
            EnrollmentClassHistory::query()
                ->where('enrollment_id', $matricula->getKey())
                ->whereNull('data_fim')
                ->lockForUpdate()
                ->get()
                ->each(function (EnrollmentClassHistory $historico) use ($dataFim): void {
                    $historico->forceFill(['data_fim' => $dataFim])->save();
                });

            $matricula->forceFill(['estado' => EnrollmentStatus::Cancelada])->save();
            $matricula->refresh();

            $this->recordAudit->execute('matricula.cancelada', $matricula, [
                'estado' => $estadoAnterior,
            ], [
                'estado' => $matricula->estado->value,
            ], $actor);

            return $matricula;
        }, 3);
    }
}
