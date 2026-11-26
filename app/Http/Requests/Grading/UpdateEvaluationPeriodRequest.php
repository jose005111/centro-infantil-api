<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\ApiFormRequest;
use App\Models\EvaluationPeriod;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateEvaluationPeriodRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $periodo = $this->route('evaluationPeriod');

        return $periodo instanceof EvaluationPeriod && Gate::allows('update', $periodo);
    }

    public function rules(): array
    {
        $periodo = $this->route('evaluationPeriod');
        $academicYearId = $this->input('academic_year_id', $periodo instanceof EvaluationPeriod ? $periodo->academic_year_id : null);

        return [
            'academic_year_id' => ['sometimes', 'required', 'integer', Rule::exists('academic_years', 'id')],
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'ordem' => [
                'sometimes',
                'required',
                'integer',
                'min:1',
                Rule::unique('evaluation_periods', 'ordem')->where('academic_year_id', $academicYearId)->ignore($periodo),
            ],
            'data_inicio' => ['sometimes', 'required', 'date'],
            'data_fim' => [
                'sometimes',
                'required',
                'date',
                Rule::when($this->filled('data_inicio'), ['after_or_equal:data_inicio']),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $periodo = $this->route('evaluationPeriod');

                if (! $periodo instanceof EvaluationPeriod || $validator->errors()->hasAny(['data_inicio', 'data_fim'])) {
                    return;
                }

                $inicio = $this->filled('data_inicio') ? (string) $this->input('data_inicio') : $periodo->data_inicio->toDateString();
                $fim = $this->filled('data_fim') ? (string) $this->input('data_fim') : $periodo->data_fim->toDateString();

                if ($fim < $inicio) {
                    $validator->errors()->add('data_fim', 'A data de fim deve ser posterior ou igual a data de inicio.');
                }
            },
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
