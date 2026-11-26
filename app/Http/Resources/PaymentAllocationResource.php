<?php

namespace App\Http\Resources;

use App\Actions\Finance\MoneyCalculator;
use App\Models\PaymentAllocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin PaymentAllocation */
class PaymentAllocationResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'payment_id' => $this->payment_id,
            'invoice_id' => $this->invoice_id,
            'numero_factura' => $this->whenLoaded('invoice', fn () => $this->invoice?->numero),
            'valor' => MoneyCalculator::format((string) $this->valor),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
