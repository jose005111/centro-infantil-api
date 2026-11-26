<?php

namespace App\Http\Requests\Grading;

use App\Http\Requests\ApiFormRequest;
use App\Models\GradingScale;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateGradingScaleRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $escala = $this->route('gradingScale');

        return $escala instanceof GradingScale && Gate::allows('update', $escala);
    }

    public function rules(): array
    {
        $escala = $this->route('gradingScale');
        $academicYearId = $this->input('academic_year_id', $escala instanceof GradingScale ? $escala->academic_year_id : null);

        return [
            'academic_year_id' => ['sometimes', 'required', 'integer', Rule::exists('academic_years', 'id')],
            'nome' => [
                'sometimes',
                'required',
                'string',
                'max:255',
                Rule::unique('grading_scales', 'nome')->where('academic_year_id', $academicYearId)->ignore($escala),
            ],
            'valor_minimo' => ['sometimes', 'required', 'integer'],
            'valor_maximo' => ['sometimes', 'required', 'integer'],
            'activo' => ['sometimes', 'boolean'],
            'niveis' => ['sometimes', 'required', 'array', 'min:1'],
            'niveis.*.designacao' => ['sometimes', 'required', 'string', 'max:255'],
            'niveis.*.descricao' => ['sometimes', 'nullable', 'string'],
            'niveis.*.valor_minimo' => ['sometimes', 'required', 'integer'],
            'niveis.*.valor_maximo' => ['sometimes', 'required', 'integer'],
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
