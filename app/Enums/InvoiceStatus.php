<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Emitida = 'emitida';
    case ParcialmentePaga = 'parcialmente_paga';
    case Paga = 'paga';
    case Anulada = 'anulada';

    public function label(): string
    {
        return match ($this) {
            self::Emitida => 'Emitida',
            self::ParcialmentePaga => 'Parcialmente paga',
            self::Paga => 'Paga',
            self::Anulada => 'Anulada',
        };
    }
}
