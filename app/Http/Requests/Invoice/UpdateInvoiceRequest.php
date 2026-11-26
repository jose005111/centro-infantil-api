<?php

namespace App\Http\Requests\Invoice;

use App\Http\Requests\ApiFormRequest;
use App\Models\Invoice;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof Invoice && Gate::allows('update', $invoice);
    }

    public function rules(): array
    {
        $invoice = $this->route('invoice');
        $dataEmissao = $invoice instanceof Invoice ? $invoice->data_emissao->toDateString() : now()->toDateString();

        return [
            'data_vencimento' => ['sometimes', 'required', 'date', 'after_or_equal:'.$dataEmissao],
            'guardian_id' => ['sometimes', 'required', 'integer', Rule::exists('guardians', 'id')],
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'after_or_equal' => 'O campo :attribute deve ser posterior ou igual a :date.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'data_vencimento' => 'data de vencimento',
            'guardian_id' => 'encarregado',
        ]);
    }
}
