<?php

namespace App\Http\Requests\User;

use App\Enums\UserProfile;
use App\Http\Requests\ApiFormRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class StoreUserRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return Gate::allows('create', User::class);
    }

    public function rules(): array
    {
        return [
            'nome' => ['required', 'string', 'max:255'],
            'nome_utilizador' => ['required', 'string', 'max:255', Rule::unique('users', 'nome_utilizador')],
            'email' => ['nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')],
            'telefone' => ['nullable', 'string', 'max:50'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'perfil' => ['required', Rule::enum(UserProfile::class)],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'nome' => 'nome',
            'nome_utilizador' => 'nome de utilizador',
            'email' => 'email',
            'telefone' => 'telefone',
            'password' => 'palavra-passe',
            'password_confirmation' => 'confirmacao da palavra-passe',
            'perfil' => 'perfil',
        ]);
    }
}
