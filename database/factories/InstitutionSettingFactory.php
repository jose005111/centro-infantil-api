<?php

namespace Database\Factories;

use App\Models\InstitutionSetting;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<InstitutionSetting> */
class InstitutionSettingFactory extends Factory
{
    public function definition(): array
    {
        return [
            'nome' => fake()->company(),
            'nif' => fake()->numerify('#########'),
            'morada' => fake()->address(),
            'telefone' => fake()->phoneNumber(),
            'email' => fake()->safeEmail(),
            'logo_caminho' => null,
        ];
    }
}
