<?php

namespace App\Http\Requests\Enrollment;

use App\Enums\EnrollmentType;
use App\Http\Requests\ApiFormRequest;
use App\Models\Enrollment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateEnrollmentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $matricula = $this->route('enrollment');

        return $matricula instanceof Enrollment && Gate::allows('update', $matricula);
    }

    public function rules(): array
    {
        return [
            'student_id' => ['prohibited'],
            'academic_year_id' => ['prohibited'],
            'school_class_id' => ['prohibited'],
            'numero_matricula' => ['prohibited'],
            'estado' => ['prohibited'],
            'tipo' => ['sometimes', 'required', Rule::enum(EnrollmentType::class)],
            'data_matricula' => ['sometimes', 'required', 'date'],
            'observacoes' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'student_id' => 'aluno',
            'academic_year_id' => 'ano lectivo',
            'school_class_id' => 'turma',
            'numero_matricula' => 'numero da matricula',
            'estado' => 'estado',
            'tipo' => 'tipo de matricula',
            'data_matricula' => 'data da matricula',
            'observacoes' => 'observacoes',
        ]);
    }
}
