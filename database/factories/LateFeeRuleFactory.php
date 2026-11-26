<?php

namespace Database\Factories;

use App\Enums\LateFeeType;
use App\Models\AcademicYear;
use App\Models\GradeLevel;
use App\Models\LateFeeRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<LateFeeRule>
 */
class LateFeeRuleFactory extends Factory
{
    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'grade_level_id' => null,
            'tipo' => LateFeeType::Percentagem->value,
            'valor' => '10.00',
            'dias_tolerancia' => 5,
            'activo' => true,
        ];
    }

    public function percentagem(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => LateFeeType::Percentagem->value,
            'valor' => '10.00',
        ]);
    }

    public function valorFixo(): static
    {
        return $this->state(fn (array $attributes): array => [
            'tipo' => LateFeeType::ValorFixo->value,
            'valor' => '2500.00',
        ]);
    }

    public function paraClasse(): static
    {
        return $this->state(fn (array $attributes): array => [
            'grade_level_id' => GradeLevel::factory(),
        ]);
    }
}
