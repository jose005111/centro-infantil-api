<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Enums\EnrollmentStatus;
use App\Models\AcademicYear;
use App\Models\Enrollment;
use App\Models\GradeLevel;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateSchoolClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(SchoolClass $schoolClass, array $data, User $actor): SchoolClass
    {
        return DB::transaction(function () use ($schoolClass, $data, $actor): SchoolClass {
            $turma = SchoolClass::query()->whereKey($schoolClass->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'nome' => $turma->nome,
                'academic_year_id' => $turma->academic_year_id,
                'grade_level_id' => $turma->grade_level_id,
                'turno' => $turma->turno->value,
                'capacidade' => $turma->capacidade,
            ];

            if (array_key_exists('academic_year_id', $data)) {
                AcademicYear::query()->whereKey($data['academic_year_id'])->lockForUpdate()->firstOrFail();
            }

            if (array_key_exists('grade_level_id', $data)) {
                $classe = GradeLevel::query()->whereKey($data['grade_level_id'])->lockForUpdate()->firstOrFail();

                if (! $classe->activo) {
                    throw ValidationException::withMessages([
                        'grade_level_id' => 'A classe indicada esta inactiva.',
                    ]);
                }
            }

            if (array_key_exists('capacidade', $data)) {
                $activas = Enrollment::query()
                    ->where('school_class_id', $turma->getKey())
                    ->where('estado', EnrollmentStatus::Activa->value)
                    ->lockForUpdate()
                    ->count();

                if ((int) $data['capacidade'] < $activas) {
                    abort(409, 'A capacidade nao pode ser inferior as matriculas activas.');
                }
            }

            if (array_key_exists('academic_year_id', $data)
                && (int) $data['academic_year_id'] !== $turma->academic_year_id
                && $turma->enrollments()->exists()) {
                abort(409, 'Nao e possivel mudar o ano lectivo de uma turma com matriculas.');
            }

            $turma->update($data);
            $turma->refresh();

            $this->recordAudit->execute('turma.actualizada', $turma, $anteriores, [
                'nome' => $turma->nome,
                'academic_year_id' => $turma->academic_year_id,
                'grade_level_id' => $turma->grade_level_id,
                'turno' => $turma->turno->value,
                'capacidade' => $turma->capacidade,
            ], $actor);

            return $turma;
        }, 3);
    }
}
