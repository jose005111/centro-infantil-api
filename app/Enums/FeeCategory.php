<?php

namespace App\Enums;

enum FeeCategory: string
{
    case Propina = 'propina';
    case Servico = 'servico';

    public function label(): string
    {
        return match ($this) {
            self::Propina => 'Propina',
            self::Servico => 'Servico',
        };
    }
}
