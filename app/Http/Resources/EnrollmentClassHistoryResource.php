<?php

namespace App\Http\Resources;

use App\Models\EnrollmentClassHistory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin EnrollmentClassHistory */
class EnrollmentClassHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'enrollment_id' => $this->enrollment_id,
            'academic_year_id' => $this->academic_year_id,
            'school_class_id' => $this->school_class_id,
            'data_inicio' => $this->data_inicio->toDateString(),
            'data_fim' => $this->data_fim?->toDateString(),
            'motivo' => $this->motivo,
            'changed_by' => $this->changed_by,
            'turma' => $this->whenLoaded('schoolClass', fn () => $this->schoolClass?->nome),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
