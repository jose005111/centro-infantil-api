<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAudit;
use App\Enums\UserProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class UpdateUser
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(User $user, array $data, User $actor): User
    {
        return DB::transaction(function () use ($user, $data, $actor): User {
            $target = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();

            if ($target->is($actor) && array_key_exists('perfil', $data)) {
                $novoPerfil = $data['perfil'] instanceof UserProfile ? $data['perfil']->value : (string) $data['perfil'];
                if ($novoPerfil !== $target->perfil->value) {
                    throw ValidationException::withMessages([
                        'perfil' => 'Nao pode alterar o proprio perfil.',
                    ]);
                }
            }

            $anteriores = $this->snapshot($target);

            $payload = [];
            foreach (['nome', 'nome_utilizador', 'email', 'telefone', 'perfil', 'activo'] as $field) {
                if (array_key_exists($field, $data)) {
                    $payload[$field] = $data[$field];
                }
            }

            $target->fill($payload);
            $target->save();

            $this->recordAudit->execute('utilizador.actualizado', $target, $anteriores, $this->snapshot($target), $actor);

            return $target->fresh();
        }, 3);
    }

    /**
     * @return array<string, mixed>
     */
    private function snapshot(User $user): array
    {
        return [
            'nome' => $user->nome,
            'nome_utilizador' => $user->nome_utilizador,
            'email' => $user->email,
            'telefone' => $user->telefone,
            'perfil' => $user->perfil->value,
            'activo' => $user->activo,
            'deve_alterar_password' => $user->deve_alterar_password,
        ];
    }
}
