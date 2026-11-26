<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAudit;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class ResetUserPassword
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    /**
     * @return array{user: User, password_temporaria: string}
     */
    public function execute(User $user, User $actor): array
    {
        return DB::transaction(function () use ($user, $actor): array {
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
            $passwordTemporaria = Str::password(16);

            $anteriores = [
                'deve_alterar_password' => $target->deve_alterar_password,
            ];

            $target->forceFill([
                'password' => $passwordTemporaria,
                'deve_alterar_password' => true,
            ])->save();

            $target->tokens()->delete();

            $this->recordAudit->execute('utilizador.password_reposta', $target, $anteriores, [
                'deve_alterar_password' => true,
            ], $actor);

            return [
                'user' => $target->fresh(),
                'password_temporaria' => $passwordTemporaria,
            ];
        }, 3);
    }
}
