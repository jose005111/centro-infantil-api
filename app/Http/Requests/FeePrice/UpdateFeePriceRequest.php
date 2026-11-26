<?php

namespace App\Http\Requests\FeePrice;

use App\Actions\Finance\MoneyCalculator;
use App\Http\Requests\ApiFormRequest;
use App\Models\FeePrice;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateFeePriceRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $feePrice = $this->route('feePrice');

        return $feePrice instanceof FeePrice && Gate::allows('update', $feePrice);
    }

    public function rules(): array
    {
        return [
            'fee_type_id' => ['sometimes', 'required', 'integer', Rule::exists('fee_types', 'id')],
            'academic_year_id' => ['sometimes', 'required', 'integer', Rule::exists('academic_years', 'id')],
            'grade_level_id' => ['nullable', 'integer', Rule::exists('grade_levels', 'id')],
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
            'classe_chave' => ['prohibited'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'fee_type_id' => 'tipo de emolumento',
            'academic_year_id' => 'ano lectivo',
            'grade_level_id' => 'classe',
            'valor' => 'valor',
            'classe_chave' => 'chave da classe',
        ]);
    }
}
