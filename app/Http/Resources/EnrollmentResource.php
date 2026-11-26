<?php

namespace App\Http\Resources;

use App\Models\Enrollment;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Enrollment */
class EnrollmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_matricula' => $this->numero_matricula,
            'student_id' => $this->student_id,
            'academic_year_id' => $this->academic_year_id,
            'school_class_id' => $this->school_class_id,
            'tipo' => $this->tipo->value,
            'estado' => $this->estado->value,
            'data_matricula' => $this->data_matricula->toDateString(),
            'observacoes' => $this->observacoes,
            'registered_by' => $this->registered_by,
            'aluno' => $this->whenLoaded('student', fn () => $this->student?->nome_completo),
            'turma' => $this->whenLoaded('schoolClass', fn () => $this->schoolClass?->nome),
            'historico' => EnrollmentClassHistoryResource::collection($this->whenLoaded('classHistories')),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
