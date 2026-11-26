<?php

namespace Database\Seeders;

use App\Enums\FeeCategory;
use App\Models\FeeType;
use Illuminate\Database\Seeder;

class FeeTypeSeeder extends Seeder
{
    public function run(): void
    {
        $tipos = [
            ['nome' => 'Matricula', 'categoria' => FeeCategory::Matricula, 'e_mensal' => false],
            ['nome' => 'Confirmacao', 'categoria' => FeeCategory::Confirmacao, 'e_mensal' => false],
            ['nome' => 'Propina', 'categoria' => FeeCategory::Propina, 'e_mensal' => true],
            ['nome' => 'Uniforme', 'categoria' => FeeCategory::Uniforme, 'e_mensal' => false],
            ['nome' => 'Outro', 'categoria' => FeeCategory::Outro, 'e_mensal' => false],
        ];

        foreach ($tipos as $tipo) {
            FeeType::query()->updateOrCreate(
                ['nome' => $tipo['nome']],
                $tipo + ['activo' => true]
            );
        }
    }
}
