<?php

namespace Database\Seeders;

use App\Models\InstitutionSetting;
use Illuminate\Database\Seeder;

class InstitutionSettingsSeeder extends Seeder
{
    public function run(): void
    {
        InstitutionSetting::query()->firstOrNew([])->fill([
            'nome' => 'Centro Infantil',
            'nif' => null,
            'morada' => null,
            'telefone' => null,
            'email' => null,
            'logo_caminho' => null,
        ])->save();
    }
}
