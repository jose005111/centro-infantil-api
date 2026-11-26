<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class AssignCaregiverToClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(SchoolClass $schoolClass, array $data, User $actor): CaregiverSchoolClass
    {
        return DB::transaction(function () use ($schoolClass, $data, $actor): CaregiverSchoolClass {
            $turma = SchoolClass::query()->whereKey($schoolClass->getKey())->lockForUpdate()->firstOrFail();
            $cuidadora = Caregiver::query()->whereKey($data['caregiver_id'])->lockForUpdate()->firstOrFail();

            $atribuicaoActiva = CaregiverSchoolClass::query()
                ->where('caregiver_id', $cuidadora->getKey())
                ->where('school_class_id', $turma->getKey())
                ->whereNull('data_fim')
                ->lockForUpdate()
                ->exists();

            if ($atribuicaoActiva) {
                abort(409, 'Esta cuidadora ja esta atribuida a turma.');
            }

            $atribuicao = CaregiverSchoolClass::query()->create([
                'caregiver_id' => $cuidadora->getKey(),
                'school_class_id' => $turma->getKey(),
                'e_responsavel' => (bool) ($data['e_responsavel'] ?? false),
                'data_inicio' => $data['data_inicio'],
                'data_fim' => null,
            ]);

            $this->recordAudit->execute('turma.cuidadora_atribuida', $atribuicao, [], [
                'caregiver_id' => $cuidadora->getKey(),
                'school_class_id' => $turma->getKey(),
                'data_inicio' => $atribuicao->data_inicio->toDateString(),
            ], $actor);

            return $atribuicao;
        }, 3);
    }
}
