<?php

namespace App\Actions\Enrollments;

use App\Actions\Audit\RecordAudit;
use App\Actions\Documents\NextDocumentNumber;
use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateEnrollment
{
    public function __construct(
        private readonly RecordAudit $recordAudit,
        private readonly NextDocumentNumber $nextDocumentNumber
    ) {}

    public function execute(array $data, User $actor): Enrollment
    {
        return DB::transaction(function () use ($data, $actor): Enrollment {
            $ano = AcademicYear::query()->whereKey($data['academic_year_id'])->lockForUpdate()->firstOrFail();

            if (array_key_exists('school_class_id', $data) && $data['school_class_id'] !== null) {
                SchoolClass::query()->whereKey($data['school_class_id'])->lockForUpdate()->firstOrFail();
            }

            $duplicada = Enrollment::query()
                ->where('student_id', $data['student_id'])
                ->where('academic_year_id', $data['academic_year_id'])
                ->lockForUpdate()
                ->exists();

            if ($duplicada) {
                throw ValidationException::withMessages([
                    'student_id' => 'Este aluno ja tem matricula neste ano lectivo.',
                ]);
            }

            $numero = $this->nextDocumentNumber->execute(
                (int) $ano->data_inicio->year,
                'matricula',
                'MAT'
            );

            $matricula = Enrollment::query()->create([
                'numero_matricula' => $numero,
                'student_id' => $data['student_id'],
                'academic_year_id' => $data['academic_year_id'],
                'school_class_id' => $data['school_class_id'] ?? null,
                'tipo' => $data['tipo'],
                'estado' => EnrollmentStatus::Pendente,
                'data_matricula' => $data['data_matricula'],
                'observacoes' => $data['observacoes'] ?? null,
                'registered_by' => $actor->getKey(),
            ]);

            $this->recordAudit->execute('matricula.criada', $matricula, [], [
                'numero_matricula' => $matricula->numero_matricula,
                'student_id' => $matricula->student_id,
                'academic_year_id' => $matricula->academic_year_id,
                'school_class_id' => $matricula->school_class_id,
                'tipo' => $matricula->tipo->value,
                'estado' => $matricula->estado->value,
                'data_matricula' => $matricula->data_matricula->toDateString(),
            ], $actor);

            return $matricula;
        }, 3);
    }
}
