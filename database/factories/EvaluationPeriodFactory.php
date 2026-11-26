<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\EvaluationPeriod;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EvaluationPeriod>
 */
class EvaluationPeriodFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'nome' => 'Periodo '.fake()->unique()->numerify('######'),
            'ordem' => fake()->unique()->numberBetween(1, 100000),
            'data_inicio' => fn (array $attributes): string => (string) AcademicYear::query()
                ->whereKey($attributes['academic_year_id'])
                ->value('data_inicio'),
            'data_fim' => fn (array $attributes): string => (string) AcademicYear::query()
                ->whereKey($attributes['academic_year_id'])
                ->value('data_fim'),
        ];
    }
}
