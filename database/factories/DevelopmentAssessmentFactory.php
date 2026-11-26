<?php

namespace Database\Factories;

use App\Models\DevelopmentArea;
use App\Models\DevelopmentAssessment;
use App\Models\Enrollment;
use App\Models\EvaluationPeriod;
use App\Models\GradingScale;
use App\Models\GradingScaleLevel;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DevelopmentAssessment>
 */
class DevelopmentAssessmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'enrollment_id' => Enrollment::factory(),
            'development_area_id' => DevelopmentArea::factory(),
            'evaluation_period_id' => fn (array $attributes): int => EvaluationPeriod::factory()
                ->state(['academic_year_id' => (int) Enrollment::query()
                    ->whereKey($attributes['enrollment_id'])
                    ->value('academic_year_id')])
                ->create()
                ->getKey(),
            'grading_scale_id' => fn (array $attributes): int => GradingScale::factory()
                ->state(['academic_year_id' => (int) Enrollment::query()
                    ->whereKey($attributes['enrollment_id'])
                    ->value('academic_year_id')])
                ->create()
                ->getKey(),
            'grading_scale_level_id' => fn (array $attributes): int => GradingScaleLevel::factory()
                ->state(['grading_scale_id' => $attributes['grading_scale_id']])
                ->create()
                ->getKey(),
            'valor' => fn (array $attributes): int => (int) GradingScaleLevel::query()
                ->whereKey($attributes['grading_scale_level_id'])
                ->value('valor_minimo'),
            'data_avaliacao' => today('Africa/Luanda')->toDateString(),
            'observacao' => null,
            'recorded_by' => User::factory(),
        ];
    }
}
