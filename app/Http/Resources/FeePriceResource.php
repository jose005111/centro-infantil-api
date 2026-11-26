<?php

namespace App\Http\Resources;

use App\Actions\Finance\MoneyCalculator;
use App\Models\FeePrice;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin FeePrice */
class FeePriceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'fee_type_id' => $this->fee_type_id,
            'tipo_emolumento' => $this->whenLoaded('feeType', fn () => $this->feeType?->nome),
            'academic_year_id' => $this->academic_year_id,
            'ano_lectivo' => $this->whenLoaded('academicYear', fn () => $this->academicYear?->nome),
            'grade_level_id' => $this->grade_level_id,
            'classe' => $this->whenLoaded('gradeLevel', fn () => $this->gradeLevel?->nome),
            'classe_chave' => (string) ($this->classe_chave ?? 0),
            'valor' => MoneyCalculator::format((string) $this->valor),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
