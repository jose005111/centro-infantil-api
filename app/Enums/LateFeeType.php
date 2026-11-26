<?php

namespace App\Enums;

enum LateFeeType: string
{
    case Percentagem = 'percentagem';
    case ValorFixo = 'valor_fixo';

    public function label(): string
    {
        return match ($this) {
            self::Percentagem => 'Percentagem',
            self::ValorFixo => 'Valor fixo',
        };
    }
}
