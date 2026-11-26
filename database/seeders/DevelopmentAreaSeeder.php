<?php

namespace Database\Seeders;

use App\Models\DevelopmentArea;
use Illuminate\Database\Seeder;

class DevelopmentAreaSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nome' => 'cognitiva'],
            ['nome' => 'linguagem'],
            ['nome' => 'motora'],
            ['nome' => 'socioemocional'],
            ['nome' => 'autonomia'],
        ] as $developmentArea) {
            DevelopmentArea::query()->firstOrCreate(
                ['nome' => $developmentArea['nome']],
                ['descricao' => null, 'activo' => true]
            );
        }
    }
}
