<?php

namespace App\Http\Resources;

use App\Models\GradingScale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GradingScale */
class GradingScaleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'nome' => $this->nome,
            'valor_minimo' => $this->valor_minimo,
            'valor_maximo' => $this->valor_maximo,
            'activo' => $this->activo,
            'ano_lectivo' => $this->whenLoaded('academicYear', fn () => $this->academicYear?->nome),
            'niveis' => GradingScaleLevelResource::collection($this->whenLoaded('levels')),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
