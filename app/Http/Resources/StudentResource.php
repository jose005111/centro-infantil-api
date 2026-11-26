<?php

namespace App\Http\Resources;

use App\Models\Student;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Student */
class StudentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'numero_processo' => $this->numero_processo,
            'nome_completo' => $this->nome_completo,
            'data_nascimento' => $this->data_nascimento->toDateString(),
            'genero' => $this->genero->value,
            'naturalidade' => $this->naturalidade,
            'nacionalidade' => $this->nacionalidade,
            'numero_documento' => $this->numero_documento,
            'morada' => $this->morada,
            'foto_caminho' => $this->foto_caminho,
            'grupo_sanguineo' => $this->grupo_sanguineo,
            'alergias' => $this->alergias,
            'observacoes_saude' => $this->observacoes_saude,
            'contacto_emergencia_nome' => $this->contacto_emergencia_nome,
            'contacto_emergencia_telefone' => $this->contacto_emergencia_telefone,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
