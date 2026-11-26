<?php

namespace Database\Seeders;

use App\Enums\UserProfile;
use App\Models\User;
use Illuminate\Database\Seeder;

class ManagerSeeder extends Seeder
{
    public function run(): void
    {
        $password = config('seeding.manager_password');

        if (! $password) {
            $this->command?->warn('Defina GESTOR_PASSWORD no .env para criar o utilizador gestor.');

            return;
        }

        $manager = User::withTrashed()->updateOrCreate(
            ['nome_utilizador' => 'gestor'],
            [
                'nome' => 'Gestor',
                'email' => null,
                'telefone' => null,
                'password' => $password,
                'perfil' => UserProfile::Gestor,
                'activo' => true,
                'deve_alterar_password' => true,
                'ultimo_acesso_em' => null,
            ]
        );

        $manager->restore();
    }
}
