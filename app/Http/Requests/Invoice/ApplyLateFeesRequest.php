<?php

namespace App\Http\Requests\Invoice;

use App\Http\Requests\ApiFormRequest;
use App\Models\Invoice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class ApplyLateFeesRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('applyLateFees', new Invoice);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'academic_year_id' => 'ano lectivo',
        ]);
    }
}
