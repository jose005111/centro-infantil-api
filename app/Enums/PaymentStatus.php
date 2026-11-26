<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Confirmado = 'confirmado';
    case Anulado = 'anulado';

    public function label(): string
    {
        return match ($this) {
            self::Confirmado => 'Confirmado',
            self::Anulado => 'Anulado',
        };
    }
}
