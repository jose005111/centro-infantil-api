<?php

namespace App\Http\Resources;

use App\Models\Caregiver;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Caregiver */
class CaregiverResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'nome_completo' => $this->nome_completo,
            'numero_documento' => $this->numero_documento,
            'telefone' => $this->telefone,
            'morada' => $this->morada,
            'funcao' => $this->funcao->value,
            'activo' => $this->activo,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
