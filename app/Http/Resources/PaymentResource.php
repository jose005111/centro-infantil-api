<?php

namespace App\Http\Resources;

use App\Actions\Finance\MoneyCalculator;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin Payment */
class PaymentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $metodo = $this->metodo->value;
        $estado = $this->estado->value;

        return [
            'id' => $this->id,
            'guardian_id' => $this->guardian_id,
            'pagador' => $this->whenLoaded('guardian', fn () => $this->guardian?->nome_completo),
            'data_pagamento' => $this->data_pagamento->toIso8601String(),
            'valor' => MoneyCalculator::format((string) $this->valor),
            'metodo' => $metodo,
            'metodo_label' => Str::headline($metodo),
            'referencia' => $this->referencia,
            'comprovativo_caminho' => $this->comprovativo_caminho,
            'estado' => $estado,
            'estado_label' => Str::headline($estado),
            'anulado_em' => $this->anulado_em?->toIso8601String(),
            'motivo_anulacao' => $this->motivo_anulacao,
            'alocacoes' => PaymentAllocationResource::collection($this->whenLoaded('allocations')),
            'recibo' => $this->whenLoaded('receipt', fn () => new ReceiptResource($this->receipt)),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
