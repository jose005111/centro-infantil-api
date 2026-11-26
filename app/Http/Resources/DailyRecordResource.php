<?php

namespace App\Http\Resources;

use App\Models\DailyRecord;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin DailyRecord */
class DailyRecordResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'data_registo' => $this->data->toDateString(),
            'presenca' => $this->presenca->value,
            'presenca_descricao' => $this->presenca->label(),
            'participacao' => $this->participacao,
            'comportamento' => $this->comportamento,
            'alimentacao' => $this->alimentacao,
            'descanso' => $this->descanso,
            'actividades' => $this->actividades,
            'observacoes' => $this->observacoes,
            'recorded_by' => $this->recorded_by,
            'matricula' => $this->whenLoaded('enrollment', fn () => new EnrollmentResource($this->enrollment)),
            'registado_por' => $this->whenLoaded('recordedBy', fn () => $this->recordedBy?->nome),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
