<?php

namespace App\Http\Resources;

use App\Models\SchoolClass;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin SchoolClass */
class SchoolClassResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'academic_year_id' => $this->academic_year_id,
            'grade_level_id' => $this->grade_level_id,
            'nome' => $this->nome,
            'idade_minima' => $this->idade_minima,
            'idade_maxima' => $this->idade_maxima,
            'turno' => $this->turno->value,
            'sala' => $this->sala,
            'capacidade' => $this->capacidade,
            'ano_lectivo' => $this->whenLoaded('academicYear', fn () => $this->academicYear?->nome),
            'classe' => $this->whenLoaded('gradeLevel', fn () => $this->gradeLevel?->nome),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
