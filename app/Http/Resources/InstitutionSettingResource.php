<?php

namespace App\Http\Resources;

use App\Models\InstitutionSetting;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin InstitutionSetting */
class InstitutionSettingResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'nif' => $this->nif,
            'morada' => $this->morada,
            'telefone' => $this->telefone,
            'email' => $this->email,
            'logo_caminho' => $this->logo_caminho,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
