<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Presente = 'presente';
    case Ausente = 'ausente';
    case Atrasado = 'atrasado';
    case Justificado = 'justificado';

    public function label(): string
    {
        return match ($this) {
            self::Presente => 'Presente',
            self::Ausente => 'Ausente',
            self::Atrasado => 'Atrasado',
            self::Justificado => 'Justificado',
        };
    }
}
