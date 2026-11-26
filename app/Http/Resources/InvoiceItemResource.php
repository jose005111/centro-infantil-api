<?php

namespace App\Http\Resources;

use App\Actions\Finance\MoneyCalculator;
use App\Models\InvoiceItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin InvoiceItem */
class InvoiceItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $multaTipo = $this->multa_tipo;

        return [
            'id' => $this->id,
            'invoice_id' => $this->invoice_id,
            'fee_type_id' => $this->fee_type_id,
            'tipo_emolumento' => $this->whenLoaded('feeType', fn () => $this->feeType?->nome),
            'descricao' => $this->descricao,
            'mes_referencia' => $this->mes_referencia?->toIso8601String(),
            'chave_cobranca' => $this->chave_cobranca,
            'quantidade' => $this->quantidade,
            'valor_unitario' => MoneyCalculator::format((string) $this->valor_unitario),
            'desconto' => MoneyCalculator::format((string) $this->desconto),
            'motivo_desconto' => $this->motivo_desconto,
            'multa' => MoneyCalculator::format((string) $this->multa),
            'multa_tipo' => $multaTipo,
            'multa_tipo_label' => $multaTipo === null ? null : Str::headline($multaTipo),
            'multa_taxa' => $this->multa_taxa === null ? null : MoneyCalculator::format((string) $this->multa_taxa),
            'multa_aplicada_em' => $this->multa_aplicada_em?->toIso8601String(),
            'total' => MoneyCalculator::format((string) $this->total),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
