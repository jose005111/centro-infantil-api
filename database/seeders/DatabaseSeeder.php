<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            ManagerSeeder::class,
            InstitutionSettingsSeeder::class,
            OrganizationSeeder::class,
            FinanceSeeder::class,
            DevelopmentAreaSeeder::class,
        ]);
    }
}
