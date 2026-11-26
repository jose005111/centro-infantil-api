<?php

namespace App\Http\Requests\Organization;

use App\Http\Requests\ApiFormRequest;
use App\Models\GradeLevel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateGradeLevelRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $classe = $this->route('gradeLevel');

        return $classe instanceof GradeLevel && Gate::allows('update', $classe);
    }

    public function rules(): array
    {
        $classe = $this->route('gradeLevel');

        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('grade_levels', 'nome')->ignore($classe)],
            'ordem' => ['sometimes', 'required', 'integer', 'min:0'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }
}
