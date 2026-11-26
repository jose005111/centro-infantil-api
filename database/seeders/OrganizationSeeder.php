<?php

namespace Database\Seeders;

use App\Models\AcademicYear;
use App\Models\GradeLevel;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['nome' => 'Bercario', 'ordem' => 1],
            ['nome' => 'Infancia', 'ordem' => 2],
            ['nome' => 'Pre-escola', 'ordem' => 3],
            ['nome' => 'Primaria', 'ordem' => 4],
        ] as $gradeLevel) {
            GradeLevel::query()->firstOrCreate(
                ['nome' => $gradeLevel['nome']],
                ['ordem' => $gradeLevel['ordem'], 'activo' => true]
            );
        }

        $ano = Carbon::now('Africa/Luanda')->year;
        $academicYear = AcademicYear::query()->firstOrCreate(
            ['nome' => 'Ano Lectivo '.$ano],
            [
                'data_inicio' => $ano.'-01-15',
                'data_fim' => $ano.'-12-20',
                'activo' => false,
            ]
        );

        AcademicYear::query()
            ->where('activo', true)
            ->whereKeyNot($academicYear->getKey())
            ->update(['activo' => false]);

        $academicYear->update(['activo' => true]);
    }
}
