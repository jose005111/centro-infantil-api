<?php

namespace App\Actions\Enrollments;

use App\Actions\Audit\RecordAudit;
use App\Enums\EnrollmentStatus;
use App\Models\Enrollment;
use App\Models\EnrollmentClassHistory;
use App\Models\GuardianStudent;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class ActivateEnrollment
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Enrollment $enrollment, User $actor): Enrollment
    {
        return DB::transaction(function () use ($enrollment, $actor): Enrollment {
            $matricula = Enrollment::query()->whereKey($enrollment->getKey())->lockForUpdate()->firstOrFail();

            if ($matricula->estado === EnrollmentStatus::Activa) {
                abort(409, 'Esta matricula ja esta activa.');
            }

            if ($matricula->school_class_id === null) {
                abort(409, 'A matricula nao tem turma atribuida.');
            }

            $temPrincipal = GuardianStudent::query()
                ->where('student_id', $matricula->student_id)
                ->where('e_principal', true)
                ->lockForUpdate()
                ->exists();

            if (! $temPrincipal) {
                abort(409, 'A matricula nao tem encarregado principal.');
            }

            $turma = SchoolClass::query()->whereKey($matricula->school_class_id)->lockForUpdate()->firstOrFail();
            $activas = Enrollment::query()
                ->where('school_class_id', $turma->getKey())
                ->whereKeyNot($matricula->getKey())
                ->where('estado', EnrollmentStatus::Activa->value)
                ->lockForUpdate()
                ->count();

            if ($activas >= $turma->capacidade) {
                abort(409, 'A turma nao tem vagas disponiveis.');
            }

            $historico = EnrollmentClassHistory::query()
                ->where('enrollment_id', $matricula->getKey())
                ->whereNull('data_fim')
                ->lockForUpdate()
                ->first();

            if ($historico === null) {
                EnrollmentClassHistory::query()->create([
                    'enrollment_id' => $matricula->getKey(),
                    'academic_year_id' => $matricula->academic_year_id,
                    'school_class_id' => $turma->getKey(),
                    'data_inicio' => today()->toDateString(),
                    'data_fim' => null,
                    'motivo' => null,
                    'changed_by' => $actor->getKey(),
                ]);
            }

            $matricula->forceFill(['estado' => EnrollmentStatus::Activa])->save();
            $matricula->refresh();

            $this->recordAudit->execute('matricula.activada', $matricula, [
                'estado' => EnrollmentStatus::Pendente->value,
            ], [
                'estado' => $matricula->estado->value,
                'school_class_id' => $matricula->school_class_id,
            ], $actor);

            return $matricula;
        }, 3);
    }
}
