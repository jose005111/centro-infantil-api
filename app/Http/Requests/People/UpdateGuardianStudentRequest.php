<?php

namespace App\Http\Requests\People;

use App\Http\Requests\ApiFormRequest;
use App\Models\GuardianStudent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateGuardianStudentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $ligacao = $this->route('guardianStudent');

        return $ligacao instanceof GuardianStudent && Gate::allows('update', $ligacao);
    }

    public function rules(): array
    {
        $ligacao = $this->route('guardianStudent');
        $studentId = $this->input('student_id', $ligacao instanceof GuardianStudent ? $ligacao->student_id : null);

        return [
            'guardian_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('guardians', 'id'),
                Rule::unique('guardian_student', 'guardian_id')->where('student_id', $studentId)->ignore($ligacao),
            ],
            'student_id' => ['sometimes', 'required', 'integer', Rule::exists('students', 'id')],
            'parentesco' => ['sometimes', 'required', 'string', 'max:255'],
            'e_principal' => ['sometimes', 'boolean'],
            'e_responsavel_financeiro' => ['sometimes', 'boolean'],
            'pode_levantar_aluno' => ['sometimes', 'boolean'],
            'pode_consultar' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'guardian_id' => 'encarregado',
            'student_id' => 'aluno',
            'parentesco' => 'parentesco',
            'e_principal' => 'encarregado principal',
            'e_responsavel_financeiro' => 'responsavel financeiro',
            'pode_levantar_aluno' => 'pode levantar aluno',
            'pode_consultar' => 'pode consultar',
        ]);
    }
}
