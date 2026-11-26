<?php

namespace App\Http\Requests\LateFeeRule;

use App\Actions\Finance\MoneyCalculator;
use App\Enums\LateFeeType;
use App\Http\Requests\ApiFormRequest;
use App\Models\LateFeeRule;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateLateFeeRuleRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $rule = $this->route('lateFeeRule');

        return $rule instanceof LateFeeRule && Gate::allows('update', $rule);
    }

    public function rules(): array
    {
        return [
            'academic_year_id' => ['sometimes', 'required', 'integer', Rule::exists('academic_years', 'id')],
            'grade_level_id' => ['nullable', 'integer', Rule::exists('grade_levels', 'id')],
            'tipo' => ['sometimes', 'required', Rule::enum(LateFeeType::class)],
            'valor' => [
                'sometimes',
                'required',
                'string',
                'regex:/^\d{1,12}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! MoneyCalculator::isPositive((string) $value)) {
                        $fail('O campo valor deve ser maior que zero.');
                    }
                },
            ],
            'dias_tolerancia' => ['integer', 'min:0'],
            'activo' => ['boolean'],
            'classe_chave' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'academic_year_id' => 'ano lectivo',
            'grade_level_id' => 'classe',
            'tipo' => 'tipo de multa',
            'valor' => 'valor',
            'dias_tolerancia' => 'dias de tolerancia',
            'classe_chave' => 'chave da classe',
        ]);
    }
}
