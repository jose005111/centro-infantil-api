<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AuditLog>
 */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'accao' => fake()->randomElement(['utilizador.criado', 'utilizador.actualizado', 'instituicao.actualizada']),
            'auditable_type' => User::class,
            'auditable_id' => fake()->numberBetween(1, 1000),
            'valores_anteriores' => null,
            'valores_novos' => ['activo' => true],
            'created_at' => fake()->dateTimeBetween('-30 days'),
        ];
    }
}
