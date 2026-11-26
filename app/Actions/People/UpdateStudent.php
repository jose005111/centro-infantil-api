<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateStudent
{
    private const AUDITAVEIS = [
        'numero_processo',
        'nome_completo',
        'data_nascimento',
        'genero',
        'naturalidade',
        'nacionalidade',
        'numero_documento',
        'morada',
        'contacto_emergencia_nome',
        'contacto_emergencia_telefone',
    ];

    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(Student $student, array $data, User $actor): Student
    {
        return DB::transaction(function () use ($student, $data, $actor): Student {
            $aluno = Student::query()->whereKey($student->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [];
            $novos = [];

            foreach (self::AUDITAVEIS as $campo) {
                if (array_key_exists($campo, $data)) {
                    $anteriores[$campo] = $aluno->$campo;
                }
            }

            $aluno->update($data);
            $aluno->refresh();

            foreach (self::AUDITAVEIS as $campo) {
                if (array_key_exists($campo, $data)) {
                    $novos[$campo] = $aluno->$campo;
                }
            }

            $this->recordAudit->execute('aluno.actualizado', $aluno, $anteriores, $novos, $actor);

            return $aluno;
        }, 3);
    }
}
