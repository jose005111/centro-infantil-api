<?php

namespace App\Http\Requests\Invoice;

use App\Http\Requests\ApiFormRequest;
use App\Models\Invoice;
use Illuminate\Support\Facades\Gate;

class CancelInvoiceRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $invoice = $this->route('invoice');

        return $invoice instanceof Invoice && Gate::allows('cancel', $invoice);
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
