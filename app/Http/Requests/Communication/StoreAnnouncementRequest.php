<?php

namespace App\Http\Requests\Communication;

use App\Http\Requests\ApiFormRequest;
use App\Models\Announcement;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreAnnouncementRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Announcement::class);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['required', 'string', 'max:255'],
            'conteudo' => ['required', 'string'],
            'para_todos' => ['required', 'boolean'],
            'publicado_em' => ['nullable', 'date'],
            'expira_em' => [
                'nullable',
                'date',
                Rule::when($this->filled('publicado_em'), ['after_or_equal:publicado_em']),
            ],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'titulo' => 'titulo',
            'conteudo' => 'conteudo',
            'para_todos' => 'para todos',
            'publicado_em' => 'data de publicacao',
            'expira_em' => 'data de expiracao',
        ]);
    }
}
