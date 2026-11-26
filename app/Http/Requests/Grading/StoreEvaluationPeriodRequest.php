<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\ApiFormRequest;
use App\Models\EvaluationPeriod;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreEvaluationPeriodRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', EvaluationPeriod::class);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'nome' => ['required', 'string', 'max:255'],
            'ordem' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('evaluation_periods', 'ordem')->where('academic_year_id', $this->input('academic_year_id')),
            ],
            'data_inicio' => ['required', 'date'],
            'data_fim' => ['required', 'date', 'after_or_equal:data_inicio'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'academic_year_id' => 'ano lectivo',
            'nome' => 'nome',
            'ordem' => 'ordem',
            'data_inicio' => 'data de inicio',
            'data_fim' => 'data de fim',
        ]);
    }
}
