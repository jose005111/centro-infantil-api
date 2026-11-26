<?php

namespace App\Actions\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class AuthenticateUser
{
    /**
     * @return array{token_type: string, token: string, expires_in: int, user: User}
     */
    public function execute(string $nomeUtilizador, string $password): array
    {
        $user = User::query()->where('nome_utilizador', $nomeUtilizador)->first();

        if (! $user instanceof User || ! Hash::check($password, $user->password) || ! $user->activo) {
            throw ValidationException::withMessages([
                'nome_utilizador' => 'As credenciais indicadas estao incorrectas.',
            ]);
        }

        $user->forceFill(['ultimo_acesso_em' => now()])->save();

        $token = $user->createToken('api')->plainTextToken;

        return [
            'token_type' => 'Bearer',
            'token' => $token,
            'expires_in' => 1440,
            'user' => $user->fresh(),
        ];
    }
}
