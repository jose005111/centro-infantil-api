<?php

namespace App\Actions\People;

use App\Actions\Audit\RecordAudit;
use App\Models\Student;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateStudent
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor): Student
    {
        return DB::transaction(function () use ($data, $actor): Student {
            $aluno = Student::query()->create([
                'numero_processo' => $data['numero_processo'],
                'nome_completo' => $data['nome_completo'],
                'data_nascimento' => $data['data_nascimento'],
                'genero' => $data['genero'],
                'naturalidade' => $data['naturalidade'] ?? null,
                'nacionalidade' => $data['nacionalidade'] ?? null,
                'numero_documento' => $data['numero_documento'] ?? null,
                'morada' => $data['morada'] ?? null,
                'foto_caminho' => $data['foto_caminho'] ?? null,
                'grupo_sanguineo' => $data['grupo_sanguineo'] ?? null,
                'alergias' => $data['alergias'] ?? null,
                'observacoes_saude' => $data['observacoes_saude'] ?? null,
                'contacto_emergencia_nome' => $data['contacto_emergencia_nome'],
                'contacto_emergencia_telefone' => $data['contacto_emergencia_telefone'],
            ]);

            $this->recordAudit->execute('aluno.criado', $aluno, [], [
                'numero_processo' => $aluno->numero_processo,
                'nome_completo' => $aluno->nome_completo,
                'data_nascimento' => $aluno->data_nascimento,
                'genero' => $aluno->genero->value,
                'contacto_emergencia_nome' => $aluno->contacto_emergencia_nome,
                'contacto_emergencia_telefone' => $aluno->contacto_emergencia_telefone,
            ], $actor);

            return $aluno;
        }, 3);
    }
}
