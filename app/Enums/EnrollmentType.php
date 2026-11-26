<?php

namespace App\Enums;

enum EnrollmentType: string
{
    case Nova = 'nova';
    case Confirmacao = 'confirmacao';

    public function label(): string
    {
        return match ($this) {
            self::Nova => 'Nova',
            self::Confirmacao => 'Confirmacao',
        };
    }
}
