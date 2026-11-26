<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\ApiFormRequest;

class ChangePasswordRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'password_atual' => ['required', 'string', 'current_password:sanctum'],
            'password_nova' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'password_atual' => 'palavra-passe actual',
            'password_nova' => 'nova palavra-passe',
            'password_nova_confirmation' => 'confirmacao da nova palavra-passe',
        ]);
    }
}
