<?php

namespace App\Http\Resources;

use App\Models\EvaluationPeriod;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EvaluationPeriod */
class EvaluationPeriodResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'nome' => $this->nome,
            'ordem' => $this->ordem,
            'data_inicio' => $this->data_inicio->toDateString(),
            'data_fim' => $this->data_fim->toDateString(),
            'ano_lectivo' => $this->whenLoaded('academicYear', fn () => $this->academicYear?->nome),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
