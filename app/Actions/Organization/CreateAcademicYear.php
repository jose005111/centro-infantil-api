<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class CreateAcademicYear
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(array $data, User $actor): AcademicYear
    {
        return DB::transaction(function () use ($data, $actor): AcademicYear {
            $activo = (bool) ($data['activo'] ?? false);

            if ($activo) {
                AcademicYear::query()
                    ->where('activo', true)
                    ->lockForUpdate()
                    ->get()
                    ->each(function (AcademicYear $outro) use ($actor): void {
                        $outro->forceFill(['activo' => false])->save();

                        $this->recordAudit->execute(
                            'ano_lectivo.desactivado',
                            $outro,
                            ['activo' => true],
                            ['activo' => false],
                            $actor
                        );
                    });
            }

            $ano = AcademicYear::query()->create([
                'nome' => $data['nome'],
                'data_inicio' => $data['data_inicio'],
                'data_fim' => $data['data_fim'],
                'activo' => $activo,
            ]);

            $this->recordAudit->execute('ano_lectivo.criado', $ano, [], [
                'nome' => $ano->nome,
                'data_inicio' => $ano->data_inicio->toDateString(),
                'data_fim' => $ano->data_fim->toDateString(),
                'activo' => $ano->activo,
            ], $actor);

            return $ano;
        }, 3);
    }
}
