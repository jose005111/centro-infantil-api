<?php

namespace App\Http\Requests\User;

use App\Enums\UserProfile;
use App\Http\Requests\ApiFormRequest;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateUserRequest extends ApiFormRequest
{
    public function authorize(): bool
    {
        $user = $this->route('user');

        return $user instanceof User && Gate::allows('update', $user);
    }

    public function rules(): array
    {
        $user = $this->route('user');
        $id = $user instanceof User ? $user->getKey() : null;

        return [
            'nome' => ['sometimes', 'required', 'string', 'max:255'],
            'nome_utilizador' => ['sometimes', 'required', 'string', 'max:255', Rule::unique('users', 'nome_utilizador')->ignore($id)],
            'email' => ['sometimes', 'nullable', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($id)],
            'telefone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'perfil' => ['sometimes', 'required', Rule::enum(UserProfile::class)],
            'activo' => ['sometimes', 'boolean'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $user = $this->route('user');
            $authUser = $this->user();

            if (! $user instanceof User || ! $authUser instanceof User) {
                return;
            }

            if ($user->is($authUser) && $this->has('perfil') && $this->input('perfil') !== $user->perfil->value) {
                $validator->errors()->add('perfil', 'Nao pode alterar o proprio perfil.');
            }
        });
    }

    public function attributes(): array
    {
        return array_merge(parent::attributes(), [
            'nome' => 'nome',
            'nome_utilizador' => 'nome de utilizador',
            'email' => 'email',
            'telefone' => 'telefone',
            'perfil' => 'perfil',
            'activo' => 'activo',
        ]);
    }
}
