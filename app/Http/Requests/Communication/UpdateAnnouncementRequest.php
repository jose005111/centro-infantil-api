<?php

namespace App\Http\Requests\Communication;

use App\Http\Requests\ApiFormRequest;
use App\Models\Announcement;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAnnouncementRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $aviso = $this->route('announcement');

        return $aviso instanceof Announcement && Gate::allows('update', $aviso);
    }

    public function rules(): array
    {
        return [
            'titulo' => ['sometimes', 'required', 'string', 'max:255'],
            'conteudo' => ['sometimes', 'required', 'string'],
            'para_todos' => ['sometimes', 'boolean'],
            'publicado_em' => ['sometimes', 'nullable', 'date'],
            'expira_em' => [
                'sometimes',
                'nullable',
                'date',
                Rule::when($this->filled('publicado_em'), ['after_or_equal:publicado_em']),
            ],
        ];
    }

    /**
     * @return array<int, callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $aviso = $this->route('announcement');

                if (! $aviso instanceof Announcement || $validator->errors()->hasAny(['publicado_em', 'expira_em'])) {
                    return;
                }

                $publicadoEm = $this->filled('publicado_em') ? (string) $this->input('publicado_em') : $aviso->publicado_em?->toIso8601String();
                $expiraEm = $this->filled('expira_em') ? (string) $this->input('expira_em') : $aviso->expira_em?->toIso8601String();

                if ($publicadoEm !== null && $expiraEm !== null && $expiraEm < $publicadoEm) {
                    $validator->errors()->add('expira_em', 'A data de expiracao deve ser posterior ou igual a data de publicacao.');
                }
            },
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
