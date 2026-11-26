<?php

namespace App\Http\Resources;

use App\Models\GradingScaleLevel;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GradingScaleLevel */
class GradingScaleLevelResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'grading_scale_id' => $this->grading_scale_id,
            'designacao' => $this->designacao,
            'descricao' => $this->descricao,
            'valor_minimo' => $this->valor_minimo,
            'valor_maximo' => $this->valor_maximo,
            'escala' => $this->whenLoaded('gradingScale', fn () => $this->gradingScale?->nome),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
