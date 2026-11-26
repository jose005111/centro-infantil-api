<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\GuardianStudent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class CreateGuardianStudent
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor): GuardianStudent
    {
        return DB::transaction(function () use ($data, $actor): GuardianStudent {
            $existentes = GuardianStudent::query()
                ->where('student_id', $data['student_id'])
                ->lockForUpdate()
                ->get();

            $this->validarFlagsUnicos($existentes, $data);

            $ligacao = GuardianStudent::query()->create([
                'guardian_id' => $data['guardian_id'],
                'student_id' => $data['student_id'],
                'parentesco' => $data['parentesco'],
                'e_principal' => (bool) ($data['e_principal'] ?? false),
                'e_responsavel_financeiro' => (bool) ($data['e_responsavel_financeiro'] ?? false),
                'pode_levantar_aluno' => (bool) ($data['pode_levantar_aluno'] ?? false),
                'pode_consultar' => (bool) ($data['pode_consultar'] ?? false),
            ]);

            $this->recordAudit->execute('aluno.encarregado_ligado', $ligacao, [], [
                'guardian_id' => $ligacao->guardian_id,
                'student_id' => $ligacao->student_id,
                'parentesco' => $ligacao->parentesco,
                'e_principal' => $ligacao->e_principal,
                'e_responsavel_financeiro' => $ligacao->e_responsavel_financeiro,
            ], $actor);

            return $ligacao;
        }, 3);
    }

    private function validarFlagsUnicos(iterable $existentes, array $data): void
    {
        foreach (['e_principal', 'e_responsavel_financeiro'] as $flag) {
            if (! (bool) ($data[$flag] ?? false)) {
                continue;
            }

            foreach ($existentes as $existente) {
                if ($existente->$flag) {
                    throw ValidationException::withMessages([
                        $flag => 'Ja existe encarregado principal para este aluno.',
                    ]);
                }
            }
        }
    }
}
