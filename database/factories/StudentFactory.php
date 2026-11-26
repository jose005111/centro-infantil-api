<?php

namespace Database\Factories;

use App\Enums\StudentGender;
use App\Models\Student;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Student>
 */
class StudentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'numero_processo' => 'PROC-'.fake()->unique()->numerify('######'),
            'nome_completo' => fake()->randomElement([
                'Joao Bento',
                'Maria Silva',
                'Ana Costa',
                'Pedro Nhonga',
                'Sofia Mateus',
            ]),
            'data_nascimento' => fake()->dateTimeBetween('-8 years', '-2 years', 'Africa/Luanda')->format('Y-m-d'),
            'genero' => fake()->randomElement(StudentGender::cases())->value,
            'naturalidade' => fake()->randomElement(['Luanda', 'Benguela', 'Huambo', 'Cabinda']),
            'nacionalidade' => 'Angolana',
            'numero_documento' => fake()->unique()->numerify('#########'),
            'morada' => 'Rua '.fake()->numberBetween(1, 200).', Luanda',
            'foto_caminho' => null,
            'grupo_sanguineo' => fake()->randomElement(['A+', 'B+', 'AB+', 'O+']),
            'alergias' => null,
            'observacoes_saude' => null,
            'contacto_emergencia_nome' => fake()->randomElement(['Maria Silva', 'Joao Bento', 'Ana Costa']),
            'contacto_emergencia_telefone' => '9'.fake()->numerify('########'),
        ];
    }

    public function comAlergias(): static
    {
        return $this->state(fn (array $attributes): array => [
            'alergias' => 'Amendoim e po',
            'observacoes_saude' => 'Sem medicacao permanente',
        ]);
    }
}
