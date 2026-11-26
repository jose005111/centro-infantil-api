<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\GradeLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateGradeLevel
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor): GradeLevel
    {
        return DB::transaction(function () use ($data, $actor): GradeLevel {
            $classe = GradeLevel::query()->create([
                'nome' => $data['nome'],
                'ordem' => $data['ordem'],
                'activo' => (bool) ($data['activo'] ?? true),
            ]);

            $this->recordAudit->execute('classe.criada', $classe, [], [
                'nome' => $classe->nome,
                'ordem' => $classe->ordem,
                'activo' => $classe->activo,
            ], $actor);

            return $classe;
        }, 3);
    }
}
