<?php

namespace App\Actions\Users;

use App\Actions\Audit\RecordAudit;
use App\Enums\UserProfile;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateUser
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor): User
    {
        return DB::transaction(function () use ($data, $actor): User {
            $user = User::query()->create([
                'nome' => $data['nome'],
                'nome_utilizador' => $data['nome_utilizador'],
                'email' => $data['email'] ?? null,
                'telefone' => $data['telefone'] ?? null,
                'password' => $data['password'],
                'perfil' => $data['perfil'] instanceof UserProfile ? $data['perfil'] : UserProfile::from((string) $data['perfil']),
                'activo' => true,
                'deve_alterar_password' => true,
            ]);

            $this->recordAudit->execute('utilizador.criado', $user, [], $this->snapshot($user), $actor);

            return $user;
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
