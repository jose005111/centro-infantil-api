<?php

namespace App\Http\Requests\Payment;

use App\Http\Requests\ApiFormRequest;
use App\Models\Payment;
use Illuminate\Support\Facades\Gate;

class CancelPaymentRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $payment = $this->route('payment');

        return $payment instanceof Payment && Gate::allows('cancel', $payment);
    }

    public function rules(): array
    {
        return [
            'motivo_anulacao' => ['required', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'motivo_anulacao' => 'motivo da anulacao',
        ]);
    }
}
