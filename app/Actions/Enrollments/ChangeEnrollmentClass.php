<?php

namespace App\Actions\Enrollments;

use App\Actions\Audit\RecordAudit;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ChangeEnrollmentClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Enrollment $enrollment, array $data, User $actor): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $data, $actor): Enrollment {
            $matricula = Enrollment::query()->whereKey($enrollment->getKey())->lockForUpdate()->firstOrFail();
            $turmaDestino = SchoolClass::query()->whereKey($data['school_class_id'])->lockForUpdate()->firstOrFail();
            $turmaOrigemId = $matricula->school_class_id;

            if ($turmaDestino->getKey() === $turmaOrigemId) {
                abort(409, 'A turma destino e igual a turma actual.');
            }

            if ((int) $turmaDestino->academic_year_id !== (int) $matricula->academic_year_id) {
                abort(409, 'A turma destino pertence a outro ano lectivo.');
            }

            $activas = Enrollment::query()
                ->where('school_class_id', $turmaDestino->getKey())
                ->whereKeyNot($matricula->getKey())
                ->where('estado', EnrollmentStatus::Activa->value)
                ->lockForUpdate()
                ->count();

            if ($activas >= $turmaDestino->capacidade) {
                abort(409, 'A turma destino nao tem vagas disponiveis.');
            }

            $dataFim = today()->toDateString();
            EnrollmentClassHistory::query()
                ->where('enrollment_id', $matricula->getKey())
                ->whereNull('data_fim')
                ->lockForUpdate()
                ->get()
                ->each(function (EnrollmentClassHistory $historico) use ($dataFim): void {
                    $historico->forceFill(['data_fim' => $dataFim])->save();
                });

            EnrollmentClassHistory::query()->create([
                'enrollment_id' => $matricula->getKey(),
                'academic_year_id' => $matricula->academic_year_id,
                'school_class_id' => $turmaDestino->getKey(),
                'data_inicio' => today()->toDateString(),
                'data_fim' => null,
                'motivo' => $data['motivo'],
                'changed_by' => $actor->getKey(),
            ]);

            $matricula->forceFill(['school_class_id' => $turmaDestino->getKey()])->save();
            $matricula->refresh();

            $this->recordAudit->execute('matricula.turma_alterada', $matricula, [
                'school_class_id' => $turmaOrigemId,
            ], [
                'school_class_id' => $matricula->school_class_id,
                'motivo' => $data['motivo'],
            ], $actor);

            return $matricula;
        }, 3);
    }
}
