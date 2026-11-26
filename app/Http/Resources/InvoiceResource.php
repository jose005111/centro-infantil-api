<?php

namespace App\Http\Resources;

use App\Actions\Finance\MoneyCalculator;
use App\Enums\PaymentStatus;
use App\Models\Invoice;
use App\Models\PaymentAllocation;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** @mixin Invoice */
class InvoiceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $estado = $this->estado->value;

        return [
            'id' => $this->id,
            'numero' => $this->numero,
            'student_id' => $this->student_id,
            'aluno' => $this->whenLoaded('student', fn () => $this->student?->nome_completo),
            'enrollment_id' => $this->enrollment_id,
            'guardian_id' => $this->guardian_id,
            'encarregado' => $this->whenLoaded('guardian', fn () => $this->guardian?->nome_completo),
            'data_emissao' => $this->data_emissao->toIso8601String(),
            'data_vencimento' => $this->data_vencimento->toIso8601String(),
            'total' => MoneyCalculator::format((string) $this->total),
            'pago' => $this->paidAmount(),
            'saldo' => MoneyCalculator::subtract(MoneyCalculator::format((string) $this->total), $this->paidAmount()),
            'estado' => $estado,
            'estado_label' => Str::headline($estado),
            'anulada_em' => $this->anulada_em?->toIso8601String(),
            'motivo_anulacao' => $this->motivo_anulacao,
            'itens' => InvoiceItemResource::collection($this->whenLoaded('items')),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }

    private function paidAmount(): string
    {
        if ($this->relationLoaded('allocations')) {
            $valores = $this->allocations
                ->filter(fn (PaymentAllocation $allocation): bool => $allocation->payment?->estado === PaymentStatus::Confirmado)
                ->pluck('valor');

            return $this->sumValues($valores);
        }

        $valores = PaymentAllocation::query()
            ->join('payments', 'payment_allocations.payment_id', '=', 'payments.id')
            ->where('payment_allocations.invoice_id', $this->getKey())
            ->where('payments.estado', PaymentStatus::Confirmado->value)
            ->pluck('payment_allocations.valor');

        return $this->sumValues($valores);
    }

    private function sumValues(Collection $values): string
    {
        return $values->reduce(
            fn (string $carry, mixed $value): string => MoneyCalculator::add($carry, (string) $value),
            '0.00'
        );
    }
}
