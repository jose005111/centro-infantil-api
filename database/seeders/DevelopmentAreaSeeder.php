<?php

namespace Database\Seeders;

use App\Models\DevelopmentArea;
use Illuminate\Database\Seeder;

class DevelopmentAreaSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['cognitiva', 'linguagem', 'motora', 'socioemocional', 'autonomia'] as $nome) {
            DevelopmentArea::query()->updateOrCreate(
                ['nome' => $nome],
                ['activo' => true]
            );
        }
    }
}
