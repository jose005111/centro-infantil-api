<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateSchoolClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor): SchoolClass
    {
        return DB::transaction(function () use ($data, $actor): SchoolClass {
            AcademicYear::query()->whereKey($data['academic_year_id'])->lockForUpdate()->firstOrFail();
            $classe = GradeLevel::query()->whereKey($data['grade_level_id'])->lockForUpdate()->firstOrFail();

            if (! $classe->activo) {
                throw ValidationException::withMessages([
                    'grade_level_id' => 'A classe indicada esta inactiva.',
                ]);
            }

            $turma = SchoolClass::query()->create([
                'academic_year_id' => $data['academic_year_id'],
                'grade_level_id' => $data['grade_level_id'],
                'nome' => $data['nome'],
                'idade_minima' => $data['idade_minima'] ?? null,
                'idade_maxima' => $data['idade_maxima'] ?? null,
                'turno' => $data['turno'],
                'sala' => $data['sala'] ?? null,
                'capacidade' => $data['capacidade'],
            ]);

            $this->recordAudit->execute('turma.criada', $turma, [], [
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
