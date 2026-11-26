<?php

namespace App\Enums;

enum StudentGender: string
{
    case Masculino = 'masculino';
    case Feminino = 'feminino';
    case Outro = 'outro';

    public function label(): string
    {
        return match ($this) {
            self::Masculino => 'Masculino',
            self::Feminino => 'Feminino',
            self::Outro => 'Outro',
        };
    }
}
