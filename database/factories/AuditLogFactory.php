<?php

namespace Database\Factories;

use App\Models\AuditLog;
use App\Models\Student;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AuditLog> */
class AuditLogFactory extends Factory
{
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'accao' => fake()->randomElement(['criar', 'editar', 'eliminar', 'anular']),
            'auditable_type' => Student::class,
            'auditable_id' => Student::factory(),
            'valores_anteriores' => null,
            'valores_novos' => null,
        ];
    }
}
