<?php

namespace App\Http\Resources;

use App\Actions\Finance\MoneyCalculator;
use App\Models\LateFeeRule;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin LateFeeRule */
class LateFeeRuleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $tipo = $this->tipo->value;

        return [
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'ano_lectivo' => $this->whenLoaded('academicYear', fn () => $this->academicYear?->nome),
            'grade_level_id' => $this->grade_level_id,
            'classe' => $this->whenLoaded('gradeLevel', fn () => $this->gradeLevel?->nome),
            'classe_chave' => (string) ($this->classe_chave ?? 0),
            'tipo' => $tipo,
            'tipo_label' => Str::headline($tipo),
            'valor' => MoneyCalculator::format((string) $this->valor),
            'dias_tolerancia' => $this->dias_tolerancia,
            'activo' => $this->activo,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
