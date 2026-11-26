<?php

namespace App\Http\Resources;

use App\Actions\Finance\MoneyCalculator;
use App\Models\Receipt;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin Receipt */
class ReceiptResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero' => $this->numero,
            'emitido_em' => $this->emitido_em->toIso8601String(),
            'payment_id' => $this->payment_id,
            'pagamento' => $this->whenLoaded('payment', fn () => [
                'data_pagamento' => $this->payment->data_pagamento->toIso8601String(),
                'valor' => MoneyCalculator::format((string) $this->payment->valor),
                'metodo' => $this->payment->metodo->value,
                'metodo_label' => Str::headline($this->payment->metodo->value),
                'referencia' => $this->payment->referencia,
                'estado' => $this->payment->estado->value,
            ]),
            'alocacoes' => $this->when(
                $this->relationLoaded('payment') && $this->payment?->relationLoaded('allocations'),
                fn () => PaymentAllocationResource::collection($this->payment->allocations)
            ),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
