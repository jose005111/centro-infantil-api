<?php

namespace App\Http\Requests\Invoice;

use App\Actions\Finance\MoneyCalculator;
use App\Http\Requests\ApiFormRequest;
use App\Models\Invoice;
use Closure;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreInvoiceRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Invoice::class);
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')],
            'enrollment_id' => [
                'nullable',
                'integer',
                Rule::exists('enrollments', 'id')->where('student_id', $this->input('student_id')),
            ],
            'guardian_id' => ['required', 'integer', Rule::exists('guardians', 'id')],
            'data_emissao' => ['required', 'date'],
            'data_vencimento' => ['required', 'date', 'after_or_equal:data_emissao'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.fee_type_id' => ['required', 'integer', Rule::exists('fee_types', 'id')],
            'items.*.descricao' => ['required', 'string', 'max:255'],
            'items.*.valor_unitario' => [
                'required',
                'string',
                'regex:/^\d{1,12}(\.\d{1,2})?$/',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if (! MoneyCalculator::isPositive((string) $value)) {
                        $fail('O campo valor unitario deve ser maior que zero.');
                    }
                },
            ],
            'items.*.quantidade' => ['required', 'integer', 'min:1'],
            'items.*.desconto' => ['nullable', 'string', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'items.*.motivo_desconto' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->hasAny(['items', 'items.*.valor_unitario', 'items.*.quantidade', 'items.*.desconto'])) {
                    return;
                }

                foreach ((array) $this->input('items', []) as $index => $item) {
                    if (! is_array($item)) {
                        continue;
                    }

                    $desconto = MoneyCalculator::format((string) ($item['desconto'] ?? '0.00'));
                    $subtotal = MoneyCalculator::multiply(
                        (string) ($item['valor_unitario'] ?? '0.00'),
                        (string) ($item['quantidade'] ?? 0)
                    );

                    if (MoneyCalculator::isPositive($desconto) && blank($item['motivo_desconto'] ?? null)) {
                        $validator->errors()->add("items.$index.motivo_desconto", 'O motivo do desconto e obrigatorio.');
                    }

                    if (MoneyCalculator::isGreaterThan($desconto, $subtotal)) {
                        $validator->errors()->add("items.$index.desconto", 'O desconto nao pode exceder o valor do item.');
                    }
                }
            },
        ];
    }

    public function messages(): array
    {
        return array_merge(parent::messages(), [
            'min.array' => 'A lista :attribute deve ter pelo menos :min elemento.',
            'after_or_equal' => 'O campo :attribute deve ser posterior ou igual a :date.',
        ]);
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'student_id' => 'aluno',
            'enrollment_id' => 'matricula',
            'guardian_id' => 'encarregado',
            'data_emissao' => 'data de emissao',
            'data_vencimento' => 'data de vencimento',
            'items' => 'itens',
            'items.*.fee_type_id' => 'tipo de emolumento',
            'items.*.descricao' => 'descricao',
            'items.*.valor_unitario' => 'valor unitario',
            'items.*.quantidade' => 'quantidade',
            'items.*.desconto' => 'desconto',
            'items.*.motivo_desconto' => 'motivo do desconto',
        ]);
    }
}
