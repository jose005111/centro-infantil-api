<?php

namespace Database\Factories;

use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Student> */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'numero_processo' => 'P'.fake()->unique()->numerify('######'),
            'nome_completo' => fake()->name(),
            'data_nascimento' => fake()->dateTimeBetween('-6 years', '-2 years'),
            'genero' => fake()->randomElement(['masculino', 'feminino']),
            'naturalidade' => fake()->city(),
            'nacionalidade' => 'Angolana',
            'numero_documento' => fake()->unique()->numerify('#########'),
            'morada' => fake()->address(),
            'foto_caminho' => null,
            'grupo_sanguineo' => fake()->randomElement(['A+', 'A-', 'B+', 'B-', 'O+', 'O-', 'AB+', 'AB-']),
            'alergias' => fake()->optional()->sentence(),
            'observacoes_saude' => fake()->optional()->sentence(),
            'contacto_emergencia_nome' => fake()->name(),
            'contacto_emergencia_telefone' => fake()->phoneNumber(),
        ];
    }
}
