<?php

namespace App\Http\Requests\Assessment;

use App\Http\Requests\ApiFormRequest;
use App\Models\DevelopmentAssessment;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreDevelopmentAssessmentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', DevelopmentAssessment::class);
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'integer', Rule::exists('enrollments', 'id')],
            'development_area_id' => ['required', 'integer', Rule::exists('development_areas', 'id')],
            'evaluation_period_id' => ['required', 'integer', Rule::exists('evaluation_periods', 'id')],
            'grading_scale_id' => ['required', 'integer', Rule::exists('grading_scales', 'id')],
            'valor' => ['required', 'integer'],
            'data_avaliacao' => ['required', 'date'],
            'observacao' => ['nullable', 'string'],
            'grading_scale_level_id' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'enrollment_id' => 'matricula',
            'development_area_id' => 'area de desenvolvimento',
            'evaluation_period_id' => 'periodo de avaliacao',
            'grading_scale_id' => 'escala',
            'grading_scale_level_id' => 'nivel da escala',
            'valor' => 'valor',
            'data_avaliacao' => 'data de avaliacao',
            'observacao' => 'observacao',
        ]);
    }
}
