<?php

namespace App\Http\Requests\InvoiceItem;

use App\Actions\Finance\MoneyCalculator;
use App\Http\Requests\ApiFormRequest;
use App\Models\InvoiceItem;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Validator;

class ApplyDiscountRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $item = $this->route('invoiceItem');

        return $item instanceof InvoiceItem && Gate::allows('discount', $item);
    }

    public function rules(): array
    {
        return [
            'desconto' => ['required', 'string', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'motivo_desconto' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $item = $this->route('invoiceItem');

                if (! $item instanceof InvoiceItem || $validator->errors()->has('desconto')) {
                    return;
                }

                $maximo = MoneyCalculator::add(
                    MoneyCalculator::multiply((string) $item->valor_unitario, (string) $item->quantidade),
                    (string) $item->multa
                );
                $desconto = MoneyCalculator::format((string) $this->input('desconto'));

                if (MoneyCalculator::isGreaterThan($desconto, $maximo)) {
                    $validator->errors()->add('desconto', 'O desconto nao pode exceder o valor do item com multa.');
                }

                if (MoneyCalculator::isPositive($desconto) && blank($this->input('motivo_desconto'))) {
                    $validator->errors()->add('motivo_desconto', 'O motivo do desconto e obrigatorio.');
                }
            },
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'desconto' => 'desconto',
            'motivo_desconto' => 'motivo do desconto',
        ]);
    }
}
