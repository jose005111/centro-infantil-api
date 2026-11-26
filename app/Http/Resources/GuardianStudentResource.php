<?php

namespace App\Http\Resources;

use App\Models\GuardianStudent;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GuardianStudent */
class GuardianStudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'guardian_id' => $this->guardian_id,
            'student_id' => $this->student_id,
            'parentesco' => $this->parentesco,
            'e_principal' => $this->e_principal,
            'e_responsavel_financeiro' => $this->e_responsavel_financeiro,
            'pode_levantar_aluno' => $this->pode_levantar_aluno,
            'pode_consultar' => $this->pode_consultar,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
