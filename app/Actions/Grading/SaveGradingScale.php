<?php

namespace App\Actions\Grading;

use App\Actions\Audit\RecordAudit;
use App\Models\GradingScale;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveGradingScale
{
    public function __construct(
        private readonly ValidateScaleLevels $validateScaleLevels,
        private readonly RecordAudit $recordAudit,
    ) {}

    public function execute(array $data, ?GradingScale $gradingScale, User $actor): GradingScale
    {
        return DB::transaction(function () use ($data, $gradingScale, $actor): GradingScale {
            $escala = null;
            $anteriores = [];

            if ($gradingScale !== null) {
                $escala = GradingScale::query()
                    ->whereKey($gradingScale->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($escala->assessments()->exists()) {
                    abort(409, 'A escala ja foi usada e nao pode ser alterada; crie outra.');
                }

                $anteriores = [
                    'academic_year_id' => $escala->academic_year_id,
                    'nome' => $escala->nome,
                    'valor_minimo' => $escala->valor_minimo,
                    'valor_maximo' => $escala->valor_maximo,
                    'activo' => $escala->activo,
                ];
            }

            $academicYearId = (int) ($data['academic_year_id'] ?? ($escala !== null ? $escala->academic_year_id : 0));
            $valorMinimo = (int) ($data['valor_minimo'] ?? ($escala !== null ? $escala->valor_minimo : 0));
            $valorMaximo = (int) ($data['valor_maximo'] ?? ($escala !== null ? $escala->valor_maximo : 0));
            $niveis = $data['niveis'] ?? [];

            if (! is_array($niveis)) {
                abort(409, 'Os niveis da escala devem cobrir todos os valores sem lacunas ou sobreposicoes.');
            }

            $this->validateScaleLevels->execute($valorMinimo, $valorMaximo, $niveis);

            $activo = (bool) ($data['activo'] ?? ($escala !== null ? $escala->activo : true));

            if ($activo) {
                $outrasActivas = GradingScale::query()
                    ->where('academic_year_id', $academicYearId)
                    ->where('activo', true)
                    ->lockForUpdate();

                if ($escala !== null) {
                    $outrasActivas->whereKeyNot($escala->getKey());
                }

                $outrasActivas->get()->each(function (GradingScale $outra) use ($actor): void {
                    $outra->forceFill(['activo' => false])->save();

                    $this->recordAudit->execute('escala.desactivada', $outra, [
                        'id' => $outra->getKey(),
                        'activo' => true,
                    ], [
                        'id' => $outra->getKey(),
                        'activo' => false,
                    ], $actor);
                });
            }

            $atributos = [
                'academic_year_id' => $academicYearId,
                'nome' => (string) ($data['nome'] ?? ($escala !== null ? $escala->nome : '')),
                'valor_minimo' => $valorMinimo,
                'valor_maximo' => $valorMaximo,
                'activo' => $activo,
            ];

            if ($escala === null) {
                $escala = GradingScale::query()->create($atributos);
                $accao = 'escala.criada';
            } else {
                $escala->update($atributos);
                $accao = 'escala.actualizada';
            }

            $escala->levels()->delete();

            foreach ($niveis as $nivel) {
                $escala->levels()->create([
                    'designacao' => $nivel['designacao'],
                    'descricao' => $nivel['descricao'] ?? null,
                    'valor_minimo' => (int) $nivel['valor_minimo'],
                    'valor_maximo' => (int) $nivel['valor_maximo'],
                ]);
            }

            $this->recordAudit->execute($accao, $escala, $anteriores, [
                'academic_year_id' => $escala->academic_year_id,
                'nome' => $escala->nome,
                'valor_minimo' => $escala->valor_minimo,
                'valor_maximo' => $escala->valor_maximo,
                'activo' => $escala->activo,
                'niveis' => count($niveis),
            ], $actor);

            return $escala;
        }, 3);
    }
}
