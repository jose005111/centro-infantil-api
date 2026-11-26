<?php

namespace App\Actions\Documents;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

final class NextDocumentNumber
{
    public function execute(int $ano, string $tipo = 'matricula', string $prefix = 'MAT'): string
    {
        return DB::transaction(function () use ($ano, $tipo, $prefix): string {
            $sequence = DocumentSequence::query()
                ->where('tipo', $tipo)
                ->where('ano', $ano)
                ->lockForUpdate()
                ->first();

            if ($sequence === null) {
                $sequence = DocumentSequence::query()->create([
                    'tipo' => $tipo,
                    'ano' => $ano,
                    'ultimo_numero' => 0,
                ]);
            }

            $sequence->increment('ultimo_numero');

            return sprintf('%s-%d-%04d', $prefix, $ano, $sequence->ultimo_numero);
        }, 3);
    }
}
