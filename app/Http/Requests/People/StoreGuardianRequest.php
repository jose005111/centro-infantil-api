<?php

namespace App\Http\Requests\People;

use App\Http\Requests\ApiFormRequest;
use App\Models\Guardian;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreGuardianRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Guardian::class);
    }

    public function rules(): array
    {
        return [
            'nome_completo' => ['required', 'string', 'max:255'],
            'tipo_documento' => ['nullable', 'string', 'max:50'],
            'numero_documento' => [
                'nullable',
                'string',
                'max:255',
                Rule::unique('guardians', 'numero_documento')->where('tipo_documento', $this->input('tipo_documento')),
            ],
            'telefone' => ['required', 'string', 'max:50'],
            'telefone_alternativo' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'morada' => ['nullable', 'string', 'max:500'],
            'profissao' => ['nullable', 'string', 'max:255'],
            'local_trabalho' => ['nullable', 'string', 'max:255'],
            'conta' => ['nullable', 'array'],
            'conta.nome_utilizador' => ['required_with:conta', 'string', 'max:255', Rule::unique('users', 'nome_utilizador')],
            'conta.email' => ['required_with:conta', 'email', 'max:255', Rule::unique('users', 'email')],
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
