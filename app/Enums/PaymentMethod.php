<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Numerario = 'numerario';
    case Transferencia = 'transferencia';
    case Multicaixa = 'multicaixa';
    case Deposito = 'deposito';
    case Outro = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::Numerario => 'Numerario',
            self::Transferencia => 'Transferencia',
            self::Multicaixa => 'Multicaixa',
            self::Deposito => 'Deposito',
            self::Outro => 'Outro',
        };
    }
}
