<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\ApiFormRequest;
use App\Models\GradingScaleLevel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreGradingScaleLevelRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', GradingScaleLevel::class);
    }

    public function rules(): array
    {
        return [
            'grading_scale_id' => ['required', 'integer', Rule::exists('grading_scales', 'id')],
            'designacao' => [
                'required',
                'string',
                'max:255',
                Rule::unique('grading_scale_levels', 'designacao')->where('grading_scale_id', $this->input('grading_scale_id')),
            ],
            'descricao' => ['nullable', 'string'],
            'valor_minimo' => ['required', 'integer'],
            'valor_maximo' => ['required', 'integer'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'grading_scale_id' => 'escala',
            'designacao' => 'designacao',
            'descricao' => 'descricao',
            'valor_minimo' => 'valor minimo',
            'valor_maximo' => 'valor maximo',
        ]);
    }
}
