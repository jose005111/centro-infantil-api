<?php

namespace App\Http\Requests\People;

use App\Enums\CaregiverFunction;
use App\Http\Requests\ApiFormRequest;
use App\Models\Caregiver;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class UpdateCaregiverRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $cuidadora = $this->route('caregiver');

        return $cuidadora instanceof Caregiver && Gate::allows('update', $cuidadora);
    }

    public function rules(): array
    {
        $cuidadora = $this->route('caregiver');
        $userId = $cuidadora instanceof Caregiver ? $cuidadora->user_id : null;

        return [
            'nome_completo' => ['sometimes', 'required', 'string', 'max:255'],
            'numero_documento' => ['nullable', 'string', 'max:255', Rule::unique('caregivers', 'numero_documento')->ignore($cuidadora)],
            'telefone' => ['sometimes', 'required', 'string', 'max:50'],
            'morada' => ['nullable', 'string', 'max:500'],
            'funcao' => ['sometimes', 'required', Rule::enum(CaregiverFunction::class)],
            'activo' => ['sometimes', 'boolean'],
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
            'numero_documento' => 'numero de documento',
            'telefone' => 'telefone',
            'morada' => 'morada',
            'funcao' => 'funcao',
            'activo' => 'activo',
        ]);
    }
}
