<?php

namespace App\Http\Resources;

use App\Models\AcademicRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin AcademicRecord */
class AcademicRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'necessidades_especiais' => $this->necessidades_especiais,
            'observacoes_gerais' => $this->observacoes_gerais,
            'parecer_final' => $this->parecer_final,
            'updated_by' => $this->updated_by,
            'matricula' => $this->whenLoaded('enrollment', fn () => $this->enrollment?->numero_matricula),
            'actualizado_por' => $this->whenLoaded('updatedBy', fn () => $this->updatedBy?->nome),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
