<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'nome_utilizador' => $this->nome_utilizador,
            'email' => $this->email,
            'telefone' => $this->telefone,
            'perfil' => $this->perfil->value,
            'perfil_label' => $this->perfil->label(),
            'activo' => $this->activo,
            'deve_alterar_password' => $this->deve_alterar_password,
            'ultimo_acesso_em' => $this->ultimo_acesso_em?->toIso8601String(),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
