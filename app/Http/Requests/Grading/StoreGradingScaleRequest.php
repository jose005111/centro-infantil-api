<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\ApiFormRequest;
use App\Models\GradingScale;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreGradingScaleRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', GradingScale::class);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['required', 'integer', Rule::exists('academic_years', 'id')],
            'nome' => [
                'required',
                'string',
                'max:255',
                Rule::unique('grading_scales', 'nome')->where('academic_year_id', $this->input('academic_year_id')),
            ],
            'valor_minimo' => ['required', 'integer'],
            'valor_maximo' => ['required', 'integer'],
            'activo' => ['sometimes', 'boolean'],
            'niveis' => ['required', 'array', 'min:1'],
            'niveis.*.designacao' => ['required', 'string', 'max:255'],
            'niveis.*.descricao' => ['nullable', 'string'],
            'niveis.*.valor_minimo' => ['required', 'integer'],
            'niveis.*.valor_maximo' => ['required', 'integer'],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'min.array' => 'A lista :attribute deve ter pelo menos :min elemento.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'academic_year_id' => 'ano lectivo',
            'nome' => 'nome',
            'valor_minimo' => 'valor minimo',
            'valor_maximo' => 'valor maximo',
            'niveis' => 'niveis',
            'niveis.*.designacao' => 'designacao do nivel',
            'niveis.*.descricao' => 'descricao do nivel',
            'niveis.*.valor_minimo' => 'valor minimo do nivel',
            'niveis.*.valor_maximo' => 'valor maximo do nivel',
        ]);
    }
}
