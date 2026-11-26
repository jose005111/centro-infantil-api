<?php

namespace App\Http\Requests\People;

use App\Enums\StudentGender;
use App\Http\Requests\ApiFormRequest;
use App\Models\Student;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $aluno = $this->route('student');

        return $aluno instanceof Student && Gate::allows('update', $aluno);
    }

    public function rules(): array
    {
        $aluno = $this->route('student');

        return [
            'numero_processo' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('students', 'numero_processo')->ignore($aluno)],
            'nome_completo' => ['sometimes', 'required', 'string', 'max:255'],
            'data_nascimento' => ['sometimes', 'required', 'date', 'before:today'],
            'genero' => ['sometimes', 'required', Rule::enum(StudentGender::class)],
            'naturalidade' => ['nullable', 'string', 'max:255'],
            'nacionalidade' => ['nullable', 'string', 'max:255'],
            'numero_documento' => ['nullable', 'string', 'max:255', Rule::unique('students', 'numero_documento')->ignore($aluno)],
            'morada' => ['nullable', 'string', 'max:500'],
            'foto_caminho' => ['nullable', 'string', 'max:500'],
            'grupo_sanguineo' => ['nullable', 'string', 'max:10'],
            'alergias' => ['nullable', 'string'],
            'observacoes_saude' => ['nullable', 'string'],
            'contacto_emergencia_nome' => ['sometimes', 'required', 'string', 'max:255'],
            'contacto_emergencia_telefone' => ['sometimes', 'required', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'numero_processo' => 'numero de processo',
            'nome_completo' => 'nome completo',
            'data_nascimento' => 'data de nascimento',
            'genero' => 'genero',
            'naturalidade' => 'naturalidade',
            'nacionalidade' => 'nacionalidade',
            'numero_documento' => 'numero de documento',
            'morada' => 'morada',
            'foto_caminho' => 'caminho da fotografia',
            'grupo_sanguineo' => 'grupo sanguineo',
            'alergias' => 'alergias',
            'observacoes_saude' => 'observacoes de saude',
            'contacto_emergencia_nome' => 'nome do contacto de emergencia',
            'contacto_emergencia_telefone' => 'telefone do contacto de emergencia',
        ]);
    }
}
