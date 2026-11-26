<?php

namespace App\Http\Requests\Organization;

use App\Http\Requests\ApiFormRequest;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateAcademicYearRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $ano = $this->route('academicYear');

        return $ano instanceof AcademicYear && Gate::allows('update', $ano);
    }

    public function rules(): array
    {
        $ano = $this->route('academicYear');

        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('academic_years', 'nome')->ignore($ano)],
            'data_inicio' => ['sometimes', 'required', 'date'],
            'data_fim' => ['sometimes', 'required', 'date'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
