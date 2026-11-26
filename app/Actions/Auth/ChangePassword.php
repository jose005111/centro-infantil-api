<?php

namespace App\Actions\Auth;

use App\Actions\Audit\RecordAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

final class ChangePassword
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(User $user, string $passwordAtual, string $passwordNova): User
    {
        $currentTokenId = $user->currentAccessToken()->getKey();

        if (! Hash::check($passwordAtual, $user->password)) {
            throw ValidationException::withMessages([
                'password_atual' => 'A palavra-passe actual esta incorrecta.',
            ]);
        }

        return DB::transaction(function () use ($user, $passwordNova, $currentTokenId): User {
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'deve_alterar_password' => $target->deve_alterar_password,
            ];

            $target->forceFill([
                'password' => $passwordNova,
                'deve_alterar_password' => false,
            ])->save();

            $target->tokens()->whereKeyNot($currentTokenId)->delete();

            $this->recordAudit->execute('utilizador.password_alterada', $target, $anteriores, [
                'deve_alterar_password' => $target->deve_alterar_password,
            ], $target);

            return $target->fresh();
        }, 3);
    }
}
