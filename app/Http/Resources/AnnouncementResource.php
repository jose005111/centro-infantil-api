<?php

namespace App\Http\Resources;

use App\Models\Announcement;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Announcement */
class AnnouncementResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'titulo' => $this->titulo,
            'conteudo' => $this->conteudo,
            'para_todos' => $this->para_todos,
            'publicado_em' => $this->publicado_em?->toIso8601String(),
            'expira_em' => $this->expira_em?->toIso8601String(),
            'created_by' => $this->created_by,
            'criado_por' => $this->whenLoaded('createdBy', fn () => $this->createdBy?->nome),
            'turmas' => SchoolClassResource::collection($this->whenLoaded('schoolClasses')),
            'created_at' => $this->created_at->toIso8601String(),
            'updated_at' => $this->updated_at->toIso8601String(),
        ];
    }
}
