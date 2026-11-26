<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\GuardianStudent;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateGuardianStudent
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(GuardianStudent $guardianStudent, array $data, User $actor): GuardianStudent
    {
        return DB::transaction(function () use ($guardianStudent, $data, $actor): GuardianStudent {
            $ligacao = GuardianStudent::query()->whereKey($guardianStudent->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'parentesco' => $ligacao->parentesco,
                'e_principal' => $ligacao->e_principal,
                'e_responsavel_financeiro' => $ligacao->e_responsavel_financeiro,
                'pode_levantar_aluno' => $ligacao->pode_levantar_aluno,
                'pode_consultar' => $ligacao->pode_consultar,
            ];

            if (array_key_exists('student_id', $data) && (int) $data['student_id'] !== $ligacao->student_id) {
                $existentes = GuardianStudent::query()
                    ->where('student_id', $data['student_id'])
                    ->whereKeyNot($ligacao->getKey())
                    ->lockForUpdate()
                    ->get();
                $this->validarFlagsUnicos($existentes, $data);
            } else {
                $existentes = GuardianStudent::query()
                    ->where('student_id', $ligacao->student_id)
                    ->whereKeyNot($ligacao->getKey())
                    ->lockForUpdate()
                    ->get();
                $this->validarFlagsUnicos($existentes, $data);
            }

            $ligacao->update($data);
            $ligacao->refresh();

            $this->recordAudit->execute('aluno.encarregado_actualizado', $ligacao, $anteriores, [
                'parentesco' => $ligacao->parentesco,
                'e_principal' => $ligacao->e_principal,
                'e_responsavel_financeiro' => $ligacao->e_responsavel_financeiro,
                'pode_levantar_aluno' => $ligacao->pode_levantar_aluno,
                'pode_consultar' => $ligacao->pode_consultar,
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
