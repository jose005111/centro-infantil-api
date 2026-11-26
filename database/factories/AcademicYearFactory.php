<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AcademicYear> */
class AcademicYearFactory extends Factory
{
    public function definition(): array
    {
        $year = fake()->unique()->year();

        return [
            'nome' => $year.'/'.($year + 1),
            'data_inicio' => $year.'-09-01',
            'data_fim' => ($year + 1).'-07-31',
            'activo' => false,
        ];
    }

    public function active(): static
    {
        return $this->state(fn (array $attributes) => [
            'activo' => true,
        ]);
    }
}
