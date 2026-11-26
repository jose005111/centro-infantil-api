<?php

namespace App\Actions\Grading;

use App\Actions\Audit\RecordAudit;
use App\Models\GradingScale;
use App\Models\GradingScaleLevel;
use App\Models\User;
use Illuminate\Support\Facades\DB;

final class SaveGradingScaleLevel
{
    public function __construct(
        private readonly ValidateScaleLevels $validateScaleLevels,
        private readonly RecordAudit $recordAudit,
    ) {}

    public function execute(array $data, ?GradingScaleLevel $gradingScaleLevel, User $actor): GradingScaleLevel
    {
        return DB::transaction(function () use ($data, $gradingScaleLevel, $actor): GradingScaleLevel {
            $nivel = null;
            $anteriores = [];

            if ($gradingScaleLevel !== null) {
                $nivel = GradingScaleLevel::query()
                    ->whereKey($gradingScaleLevel->getKey())
                    ->lockForUpdate()
                    ->firstOrFail();

                $anteriores = [
                    'id' => $nivel->getKey(),
                    'grading_scale_id' => $nivel->grading_scale_id,
                    'designacao' => $nivel->designacao,
                    'valor_minimo' => $nivel->valor_minimo,
                    'valor_maximo' => $nivel->valor_maximo,
                ];
            }

            $gradingScaleId = (int) ($data['grading_scale_id'] ?? ($nivel !== null ? $nivel->grading_scale_id : 0));
            $escala = GradingScale::query()
                ->whereKey($gradingScaleId)
                ->lockForUpdate()
                ->firstOrFail();

            if ($escala->assessments()->exists()) {
                abort(409, 'A escala ja foi usada e nao pode ser alterada; crie outra.');
            }

            $designacao = (string) ($data['designacao'] ?? ($nivel !== null ? $nivel->designacao : ''));
            $valorMinimo = (int) ($data['valor_minimo'] ?? ($nivel !== null ? $nivel->valor_minimo : 0));
            $valorMaximo = (int) ($data['valor_maximo'] ?? ($nivel !== null ? $nivel->valor_maximo : 0));
            $descricao = array_key_exists('descricao', $data) ? $data['descricao'] : $nivel?->descricao;

            $duplicado = GradingScaleLevel::query()
                ->where('grading_scale_id', $escala->getKey())
                ->where('designacao', $designacao);

            if ($nivel !== null) {
                $duplicado->whereKeyNot($nivel->getKey());
            }

            if ($duplicado->exists()) {
                abort(409, 'Ja existe um nivel com esta designacao na escala.');
            }

            $niveisQuery = GradingScaleLevel::query()
                ->where('grading_scale_id', $escala->getKey())
                ->orderBy('valor_minimo');

            if ($nivel !== null) {
                $niveisQuery->whereKeyNot($nivel->getKey());
            }

            $niveis = $niveisQuery->get()
                ->map(fn (GradingScaleLevel $outro): array => [
                    'designacao' => $outro->designacao,
                    'valor_minimo' => (int) $outro->valor_minimo,
                    'valor_maximo' => (int) $outro->valor_maximo,
                ])
                ->all();

            $niveis[] = [
                'designacao' => $designacao,
                'valor_minimo' => $valorMinimo,
                'valor_maximo' => $valorMaximo,
            ];

            usort($niveis, fn (array $a, array $b): int => $a['valor_minimo'] <=> $b['valor_minimo']);

            $this->validateScaleLevels->execute($escala->valor_minimo, $escala->valor_maximo, $niveis);

            $atributos = [
                'grading_scale_id' => $escala->getKey(),
                'designacao' => $designacao,
                'descricao' => $descricao,
                'valor_minimo' => $valorMinimo,
                'valor_maximo' => $valorMaximo,
            ];

            if ($nivel === null) {
                $nivel = GradingScaleLevel::query()->create($atributos);
            } else {
                $nivel->update($atributos);
            }

            $this->recordAudit->execute('nivel.guardado', $nivel, $anteriores, [
                'id' => $nivel->getKey(),
                'grading_scale_id' => $nivel->grading_scale_id,
                'designacao' => $nivel->designacao,
                'valor_minimo' => $nivel->valor_minimo,
                'valor_maximo' => $nivel->valor_maximo,
            ], $actor);

            return $nivel;
        }, 3);
    }
}
