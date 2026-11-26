<?php

namespace App\Http\Requests\People;

use App\Http\Requests\ApiFormRequest;
use App\Models\GuardianStudent;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreGuardianStudentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', GuardianStudent::class);
    }

    public function rules(): array
    {
        return [
            'guardian_id' => [
                'required',
                'integer',
                Rule::exists('guardians', 'id'),
                Rule::unique('guardian_student', 'guardian_id')->where('student_id', $this->input('student_id')),
            ],
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')],
            'parentesco' => ['required', 'string', 'max:255'],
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
