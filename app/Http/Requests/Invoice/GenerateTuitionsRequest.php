<?php

namespace App\Http\Requests\Invoice;

use App\Http\Requests\ApiFormRequest;
use App\Models\Invoice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class GenerateTuitionsRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('generateTuitions', Invoice::class);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['nullable', 'integer', Rule::exists('academic_years', 'id')],
            'mes_referencia' => ['nullable', 'date_format:Y-m-01'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'academic_year_id' => 'ano lectivo',
            'mes_referencia' => 'mes de referencia',
        ]);
    }
}
