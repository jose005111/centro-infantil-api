<?php

namespace App\Http\Requests\Enrollment;

use App\Enums\EnrollmentType;
use App\Http\Requests\ApiFormRequest;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreEnrollmentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Enrollment::class);
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')],
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'school_class_id' => [
                'nullable',
                'integer',
                Rule::exists('school_classes', 'id')->where('academic_year_id', $this->input('academic_year_id')),
            ],
            'tipo' => ['required', Rule::enum(EnrollmentType::class)],
            'data_matricula' => ['required', 'date'],
            'observacoes' => ['nullable', 'string'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $duplicada = Enrollment::query()
                    ->where('student_id', $this->input('student_id'))
                    ->where('academic_year_id', $this->input('academic_year_id'))
                    ->exists();

                if ($duplicada) {
                    $validator->errors()->add('student_id', 'Este aluno ja tem matricula neste ano lectivo.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'student_id' => 'aluno',
            'academic_year_id' => 'ano lectivo',
            'school_class_id' => 'turma',
            'tipo' => 'tipo de matricula',
            'data_matricula' => 'data da matricula',
            'observacoes' => 'observacoes',
        ]);
    }
}
