<?php

namespace App\Http\Requests\SchoolClass;

use App\Enums\SchoolShift;
use App\Http\Requests\ApiFormRequest;
use App\Models\SchoolClass;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateSchoolClassRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $turma = $this->route('schoolClass');

        return $turma instanceof SchoolClass && Gate::allows('update', $turma);
    }

    public function rules(): array
    {
        $turma = $this->route('schoolClass');
        $anoId = $this->input('academic_year_id', $turma instanceof SchoolClass ? $turma->academic_year_id : null);

        return [
            'academic_year_id' => ['sometimes', 'required', 'integer', Rule::exists('academic_years', 'id')],
            'grade_level_id' => ['sometimes', 'required', 'integer', Rule::exists('grade_levels', 'id')],
            'nome' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('school_classes', 'nome')->where('academic_year_id', $anoId)->ignore($turma),
            ],
            'idade_minima' => ['nullable', 'integer', 'min:0', 'max:255'],
            'idade_maxima' => ['nullable', 'integer', 'min:0', 'max:255'],
            'turno' => ['sometimes', 'required', Rule::enum(SchoolShift::class)],
            'sala' => ['nullable', 'string', 'max:255'],
            'capacidade' => ['sometimes', 'required', 'integer', 'min:1', 'max:65535'],
        ];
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
