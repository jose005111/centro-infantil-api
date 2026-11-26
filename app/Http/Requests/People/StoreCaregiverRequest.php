<?php

namespace App\Http\Requests\People;

use App\Enums\CaregiverFunction;
use App\Http\Requests\ApiFormRequest;
use App\Models\Caregiver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreCaregiverRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', Caregiver::class);
    }

    public function rules(): array
    {
        return [
            'nome_completo' => ['required', 'string', 'max:255'],
            'numero_documento' => ['nullable', 'string', 'max:255', Rule::unique('caregivers', 'numero_documento')],
            'telefone' => ['required', 'string', 'max:50'],
            'morada' => ['nullable', 'string', 'max:500'],
            'funcao' => ['required', Rule::enum(CaregiverFunction::class)],
            'activo' => ['sometimes', 'boolean'],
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
            'numero_documento' => 'numero de documento',
            'telefone' => 'telefone',
            'morada' => 'morada',
            'funcao' => 'funcao',
            'activo' => 'activo',
        ]);
    }
}
