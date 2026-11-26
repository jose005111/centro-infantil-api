<?php

namespace App\Http\Resources;

use App\Models\FeeType;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Str;

/** @mixin FeeType */
class FeeTypeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $categoria = $this->categoria->value;

        return [
            'id' => $this->id,
            'nome' => $this->nome,
            'categoria' => $categoria,
            'categoria_label' => Str::headline($categoria),
            'e_mensal' => $this->e_mensal,
            'activo' => $this->activo,
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
