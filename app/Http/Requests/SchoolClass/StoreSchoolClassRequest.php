<?php

namespace App\Http\Requests\SchoolClass;

use App\Enums\SchoolShift;
use App\Http\Requests\ApiFormRequest;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreSchoolClassRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', SchoolClass::class);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'grade_level_id' => ['required', 'integer', Rule::exists('grade_levels', 'id')],
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('school_classes', 'nome')->where('academic_year_id', $this->input('academic_year_id')),
            ],
            'idade_minima' => ['nullable', 'integer', 'min:0', 'max:255'],
            'idade_maxima' => ['nullable', 'integer', 'min:0', 'max:255', 'gte:idade_minima'],
            'turno' => ['required', Rule::enum(SchoolShift::class)],
            'sala' => ['nullable', 'string', 'max:255'],
            'capacidade' => ['required', 'integer', 'min:1', 'max:65535'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $minima = $this->input('idade_minima');
                $maxima = $this->input('idade_maxima');

                if ($minima !== null && $maxima !== null && (int) $minima > (int) $maxima) {
                    $validator->errors()->add('idade_maxima', 'A idade maxima nao pode ser menor que a idade minima.');
                }
            },
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'gte' => 'O campo :attribute deve ser maior ou igual a :value.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'academic_year_id' => 'ano lectivo',
            'grade_level_id' => 'classe',
            'nome' => 'nome da turma',
            'idade_minima' => 'idade minima',
            'idade_maxima' => 'idade maxima',
            'turno' => 'turno',
            'sala' => 'sala',
            'capacidade' => 'capacidade',
        ]);
    }
}
