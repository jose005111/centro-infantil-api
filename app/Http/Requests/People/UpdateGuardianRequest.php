<?php

namespace App\Http\Requests\People;

use App\Http\Requests\ApiFormRequest;
use App\Models\Guardian;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateGuardianRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $guardian = $this->route('guardian');

        return $guardian instanceof Guardian && Gate::allows('update', $guardian);
    }

    public function rules(): array
    {
        $guardian = $this->route('guardian');
        $userId = $guardian instanceof Guardian ? $guardian->user_id : null;

        return [
            'nome_completo' => ['sometimes', 'required', 'string', 'max:255'],
            'tipo_documento' => ['nullable', 'string', 'max:50'],
            'numero_documento' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('guardians', 'numero_documento')
                    ->where('tipo_documento', $this->input('tipo_documento'))
                    ->ignore($guardian),
            ],
            'telefone' => ['sometimes', 'required', 'string', 'max:50'],
            'telefone_alternativo' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'morada' => ['nullable', 'string', 'max:500'],
            'profissao' => ['nullable', 'string', 'max:255'],
            'local_trabalho' => ['nullable', 'string', 'max:255'],
            'conta' => ['nullable', 'array'],
            'conta.nome_utilizador' => ['required_with:conta', 'string', 'max:255', Rule::unique('users', 'nome_utilizador')->ignore($userId ?? 0)],
            'conta.email' => ['required_with:conta', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId ?? 0)],
            'conta.telefone' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'nome_completo' => 'nome completo',
            'tipo_documento' => 'tipo de documento',
            'numero_documento' => 'numero de documento',
            'telefone' => 'telefone',
            'telefone_alternativo' => 'telefone alternativo',
            'email' => 'email',
            'morada' => 'morada',
            'profissao' => 'profissao',
            'local_trabalho' => 'local de trabalho',
        ]);
    }
}
