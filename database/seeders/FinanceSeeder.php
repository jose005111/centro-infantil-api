<?php

namespace Database\Seeders;

use App\Enums\FeeCategory;
use App\Models\FeeType;
use Illuminate\Database\Seeder;

class FinanceSeeder extends Seeder
{
    public function run(): void
    {
        $feeTypes = [
            [
                'nome' => 'Propina',
                'categoria' => FeeCategory::Propina->value,
                'e_mensal' => true,
                'activo' => true,
            ],
            [
                'nome' => 'Matricula',
                'categoria' => FeeCategory::Servico->value,
                'e_mensal' => false,
                'activo' => true,
            ],
            [
                'nome' => 'Confirmacao',
                'categoria' => FeeCategory::Servico->value,
                'e_mensal' => false,
                'activo' => true,
            ],
            [
                'nome' => 'Uniforme',
                'categoria' => FeeCategory::Servico->value,
                'e_mensal' => false,
                'activo' => true,
            ],
            [
                'nome' => 'Outro',
                'categoria' => FeeCategory::Servico->value,
                'e_mensal' => false,
                'activo' => true,
            ],
        ];

        foreach ($feeTypes as $feeType) {
            FeeType::query()->firstOrCreate(
                ['nome' => $feeType['nome']],
                [
                    'categoria' => $feeType['categoria'],
                    'e_mensal' => $feeType['e_mensal'],
                    'activo' => $feeType['activo'],
                ]
            );
        }
    }
}
