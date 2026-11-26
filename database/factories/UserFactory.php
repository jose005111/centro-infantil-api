<?php

namespace Database\Factories;

use App\Enums\UserProfile;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nome' => fake()->name(),
            'nome_utilizador' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'telefone' => fake()->phoneNumber(),
            'password' => static::$password ??= Hash::make('password'),
            'perfil' => UserProfile::Secretaria,
            'activo' => true,
            'deve_alterar_password' => false,
            'ultimo_acesso_em' => now(),
            'remember_token' => Str::random(10),
        ];
    }

    public function gestor(): static
    {
        return $this->state(fn (array $attributes) => [
            'perfil' => UserProfile::Gestor,
        ]);
    }

    public function cuidadora(): static
    {
        return $this->state(fn (array $attributes) => [
            'perfil' => UserProfile::Cuidadora,
        ]);
    }

    public function encarregado(): static
    {
        return $this->state(fn (array $attributes) => [
            'perfil' => UserProfile::Encarregado,
        ]);
    }

    public function inactivo(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => false,
        ]);
    }

    public function mustChangePassword(): static
    {
        return $this->state(fn (array $attributes) => [
            'deve_alterar_password' => true,
            'ultimo_acesso_em' => null,
        ]);
    }
}
