<?php

namespace App\Actions\Organization;

use App\Actions\Audit\RecordAudit;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class UpdateAcademicYear
{
    public function __construct(private readonly RecordAudit $recordAudit) {}

    public function execute(AcademicYear $academicYear, array $data, User $actor): AcademicYear
    {
        return DB::transaction(function () use ($academicYear, $data, $actor): AcademicYear {
            $ano = AcademicYear::query()->whereKey($academicYear->getKey())->lockForUpdate()->firstOrFail();
            $anteriores = [
                'nome' => $ano->nome,
                'data_inicio' => $ano->data_inicio,
                'data_fim' => $ano->data_fim,
                'activo' => $ano->activo,
            ];

            if (array_key_exists('activo', $data) && (bool) $data['activo']) {
                AcademicYear::query()
                    ->whereKeyNot($ano->getKey())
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

            $ano->update($data);
            $ano->refresh();

            $this->recordAudit->execute('ano_lectivo.actualizado', $ano, $anteriores, [
                'nome' => $ano->nome,
                'data_inicio' => $ano->data_inicio,
                'data_fim' => $ano->data_fim,
                'activo' => $ano->activo,
            ], $actor);

            return $ano;
        }, 3);
    }
}
