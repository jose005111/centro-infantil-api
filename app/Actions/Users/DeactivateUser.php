<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAudit;
use App\Enums\UserProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class DeactivateUser
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(User $user, User $actor): User
    {
        return DB::transaction(function () use ($user, $actor): User {
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($target->is($actor)) {
                throw ValidationException::withMessages([
                    'user' => 'Nao pode desactivar a propria conta.',
                ]);
            }

            if ($target->perfil === UserProfile::Gestor && $target->activo) {
                $gestoresActivos = User::query()
                    ->where('perfil', UserProfile::Gestor)
                    ->where('activo', true)
                    ->whereNull('deleted_at')
                    ->lockForUpdate()
                    ->count();

                if ($gestoresActivos <= 1) {
                    throw ValidationException::withMessages([
                        'user' => 'Nao pode desactivar o ultimo gestor activo.',
                    ]);
                }
            }

            $anteriores = [
                'activo' => $target->activo,
                'deleted_at' => $target->deleted_at?->toIso8601String(),
            ];

            $target->forceFill(['activo' => false])->save();
            $target->tokens()->delete();
            $target->delete();

            $this->recordAudit->execute('utilizador.desactivado', $target, $anteriores, [
                'activo' => false,
                'deleted_at' => $target->fresh()?->deleted_at?->toIso8601String(),
            ], $actor);

            return $target->fresh() ?? $target;
        }, 3);
    }
}
