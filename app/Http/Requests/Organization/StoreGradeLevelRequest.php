<?php

namespace App\Http\Requests\Organization;

use App\Http\Requests\ApiFormRequest;
use App\Models\GradeLevel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreGradeLevelRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', GradeLevel::class);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255', Rule::unique('grade_levels', 'nome')],
            'ordem' => ['required', 'integer', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
