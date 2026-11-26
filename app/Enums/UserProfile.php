<?php

namespace App\Enums;

enum UserProfile: string
{
    case Gestor = 'gestor';
    case Secretaria = 'secretaria';
    case Encarregado = 'encarregado';
}
