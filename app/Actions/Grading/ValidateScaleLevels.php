<?php

namespace App\Actions\Grading;

final class ValidateScaleLevels
{
    private const MENSAGEM_COBERTURA = 'Os niveis da escala devem cobrir todos os valores sem lacunas ou sobreposicoes.';

    public function execute(int $minimo, int $maximo, array $niveis): void
    {
        if ($minimo > $maximo || $niveis === []) {
            abort(409, self::MENSAGEM_COBERTURA);
        }

        $valorEsperado = $minimo;

        foreach ($niveis as $nivel) {
            if (! is_array($nivel) || ! isset($nivel['designacao'], $nivel['valor_minimo'], $nivel['valor_maximo'])) {
                abort(409, self::MENSAGEM_COBERTURA);
            }

            if (! is_string($nivel['designacao']) || trim($nivel['designacao']) === '') {
                abort(409, self::MENSAGEM_COBERTURA);
            }

            $minimoNivel = (int) $nivel['valor_minimo'];
            $maximoNivel = (int) $nivel['valor_maximo'];

            if (
                $minimoNivel > $maximoNivel
                || $minimoNivel < $minimo
                || $maximoNivel > $maximo
                || $minimoNivel !== $valorEsperado
            ) {
                abort(409, self::MENSAGEM_COBERTURA);
            }

            $valorEsperado = $maximoNivel + 1;
        }

        if ($valorEsperado !== $maximo + 1) {
            abort(409, self::MENSAGEM_COBERTURA);
        }
    }
}
