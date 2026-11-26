<?php

namespace App\Http\Requests\FeeType;

use App\Enums\FeeCategory;
use App\Http\Requests\ApiFormRequest;
use App\Models\FeeType;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreFeeTypeRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', FeeType::class);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255', Rule::unique('fee_types', 'nome')],
            'categoria' => ['required', Rule::enum(FeeCategory::class)],
            'e_mensal' => ['boolean'],
            'activo' => ['boolean'],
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
