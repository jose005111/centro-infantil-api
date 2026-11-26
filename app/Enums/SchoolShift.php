<?php

namespace App\Enums;

enum SchoolShift: string
{
    case Manha = 'manha';
    case Tarde = 'tarde';
    case Noite = 'noite';
    case Integral = 'integral';

    public function label(): string
    {
        return match ($this) {
            self::Manha => 'Manha',
            self::Tarde => 'Tarde',
            self::Noite => 'Noite',
            self::Integral => 'Integral',
        };
    }
}
