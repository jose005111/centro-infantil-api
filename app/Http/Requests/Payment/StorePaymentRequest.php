<?php

namespace App\Http\Requests\Payment;

use App\Actions\Finance\MoneyCalculator;
use App\Enums\PaymentMethod;
use App\Http\Requests\ApiFormRequest;
use App\Models\Payment;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StorePaymentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Payment::class);
    }

    public function rules(): array
    {
        return [
            'guardian_id' => ['nullable', 'integer', Rule::exists('guardians', 'id')],
            'data_pagamento' => ['required', 'date'],
            'metodo' => ['required', Rule::enum(PaymentMethod::class)],
            'referencia' => ['nullable', 'string', 'max:100'],
            'comprovativo_caminho' => ['nullable', 'string', 'max:255'],
            'valor' => [
                'required',
                'string',
                'regex:/^\d{1,12}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! MoneyCalculator::isPositive((string) $value)) {
                        $fail('O campo valor deve ser maior que zero.');
                    }
                },
            ],
            'allocations' => ['required', 'array', 'min:1'],
            'allocations.*.invoice_id' => ['required', 'integer', Rule::exists('invoices', 'id')],
            'allocations.*.valor' => [
                'required',
                'string',
                'regex:/^\d{1,12}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! MoneyCalculator::isPositive((string) $value)) {
                        $fail('O campo valor deve ser maior que zero.');
                    }
                },
            ],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['valor', 'allocations', 'allocations.*.valor'])) {
                    return;
                }

                $soma = collect((array) $this->input('allocations', []))->reduce(
                    fn (string $carry, mixed $allocation): string => MoneyCalculator::add(
                        $carry,
                        (string) (is_array($allocation) ? ($allocation['valor'] ?? '0.00') : '0.00')
                    ),
                    '0.00'
                );

                if (MoneyCalculator::compare($soma, (string) $this->input('valor')) !== 0) {
                    $validator->errors()->add('allocations', 'A soma das alocacoes tem de ser igual ao valor do pagamento.');
                }
            },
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
            'guardian_id' => 'encarregado',
            'data_pagamento' => 'data de pagamento',
            'metodo' => 'metodo de pagamento',
            'referencia' => 'referencia',
            'comprovativo_caminho' => 'comprovativo',
            'valor' => 'valor',
            'allocations' => 'alocacoes',
            'allocations.*.invoice_id' => 'factura',
            'allocations.*.valor' => 'valor alocado',
        ]);
    }
}
