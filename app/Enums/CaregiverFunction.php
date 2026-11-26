<?php

namespace App\Enums;

enum CaregiverFunction: string
{
    case Cuidadora = 'cuidadora';
    case Educadora = 'educadora';

    public function label(): string
    {
        return match ($this) {
            self::Cuidadora => 'Cuidadora',
            self::Educadora => 'Educadora',
        };
    }
}
