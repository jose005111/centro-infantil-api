<?php

namespace Database\Factories;

use App\Models\Caregiver;
use App\Models\CaregiverSchoolClass;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CaregiverSchoolClass>
 */
class CaregiverSchoolClassFactory extends Factory
{
    public function definition(): array
    {
        return [
            'caregiver_id' => Caregiver::factory(),
            'school_class_id' => SchoolClass::factory(),
            'e_responsavel' => false,
            'data_inicio' => today('Africa/Luanda')->toDateString(),
            'data_fim' => null,
        ];
    }

    public function responsavel(): static
    {
        return $this->state(fn (array $attributes): array => [
            'e_responsavel' => true,
        ]);
    }
}
