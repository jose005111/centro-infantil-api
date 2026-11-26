<?php

namespace App\Http\Requests\FeeType;

use App\Enums\FeeCategory;
use App\Http\Requests\ApiFormRequest;
use App\Models\FeeType;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateFeeTypeRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $feeType = $this->route('feeType');

        return $feeType instanceof FeeType && Gate::allows('update', $feeType);
    }

    public function rules(): array
    {
        $feeType = $this->route('feeType');
        $id = $feeType instanceof FeeType ? $feeType->getKey() : null;

        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('fee_types', 'nome')->ignore($id)],
            'categoria' => ['sometimes', 'required', Rule::enum(FeeCategory::class)],
            'e_mensal' => ['sometimes', 'boolean'],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'nome' => 'nome do tipo de emolumento',
            'categoria' => 'categoria',
            'e_mensal' => 'mensal',
            'activo' => 'activo',
        ]);
    }
}
