<?php

namespace App\Enums;

enum DevelopmentLevel: string
{
    case NaoIniciado = 'nao_iniciado';
    case EmDesenvolvimento = 'em_desenvolvimento';
    case Adquirido = 'adquirido';
}
