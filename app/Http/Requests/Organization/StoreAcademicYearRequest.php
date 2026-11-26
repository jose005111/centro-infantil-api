<?php

namespace App\Http\Requests\Organization;

use App\Http\Requests\ApiFormRequest;
use App\Models\AcademicYear;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreAcademicYearRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', AcademicYear::class);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255', Rule::unique('academic_years', 'nome')],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after:data_inicio'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
