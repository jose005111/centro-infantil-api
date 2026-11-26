<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class RemoveCaregiverFromClass
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(SchoolClass $schoolClass, Caregiver $caregiver, User $actor): void
    {
        DB::transaction(function () use ($schoolClass, $caregiver, $actor): void {
            $atribuicoes = CaregiverSchoolClass::query()
                ->where('school_class_id', $schoolClass->getKey())
                ->where('caregiver_id', $caregiver->getKey())
                ->whereNull('data_fim')
                ->lockForUpdate()
                ->get();

            if ($atribuicoes->isEmpty()) {
                abort(409, 'Esta cuidadora nao esta atribuida a turma.');
            }

            $dataFim = today()->toDateString();

            foreach ($atribuicoes as $atribuicao) {
                $atribuicao->forceFill(['data_fim' => $dataFim])->save();

                $this->recordAudit->execute('turma.cuidadora_removida', $atribuicao, [
                    'data_fim' => null,
                ], [
                    'data_fim' => $dataFim,
                ], $actor);
            }
        }, 3);
    }
}
