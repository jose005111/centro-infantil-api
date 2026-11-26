<?php

namespace App\Enums;

enum UserProfile: string
{
    case Gestor = 'gestor';
    case Secretaria = 'secretaria';
    case Cuidadora = 'cuidadora';
    case Encarregado = 'encarregado';

    public function label(): string
    {
        return match ($this) {
            self::Gestor => 'Gestor',
            self::Secretaria => 'Secretaria',
            self::Cuidadora => 'Cuidadora',
            self::Encarregado => 'Encarregado',
        };
    }
}
