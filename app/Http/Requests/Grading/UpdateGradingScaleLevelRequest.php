<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\ApiFormRequest;
use App\Models\GradingScaleLevel;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateGradingScaleLevelRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $nivel = $this->route('gradingScaleLevel');

        return $nivel instanceof GradingScaleLevel && Gate::allows('update', $nivel);
    }

    public function rules(): array
    {
        $nivel = $this->route('gradingScaleLevel');
        $gradingScaleId = $this->input('grading_scale_id', $nivel instanceof GradingScaleLevel ? $nivel->grading_scale_id : null);

        return [
            'grading_scale_id' => ['sometimes', 'required', 'integer', Rule::exists('grading_scales', 'id')],
            'designacao' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('grading_scale_levels', 'designacao')->where('grading_scale_id', $gradingScaleId)->ignore($nivel),
            ],
            'descricao' => ['sometimes', 'nullable', 'string'],
            'valor_minimo' => ['sometimes', 'required', 'integer'],
            'valor_maximo' => ['sometimes', 'required', 'integer'],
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
