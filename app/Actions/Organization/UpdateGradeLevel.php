<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\GradeLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateGradeLevel
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(GradeLevel $gradeLevel, array $data, User $actor): GradeLevel
    {
        return DB::transaction(function () use ($gradeLevel, $data, $actor): GradeLevel {
            $classe = GradeLevel::query()->whereKey($gradeLevel->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'nome' => $classe->nome,
                'ordem' => $classe->ordem,
                'activo' => $classe->activo,
            ];

            $classe->update($data);
            $classe->refresh();

            $this->recordAudit->execute('classe.actualizada', $classe, $anteriores, [
                'nome' => $classe->nome,
                'ordem' => $classe->ordem,
                'activo' => $classe->activo,
            ], $actor);

            return $classe;
        }, 3);
    }
}
