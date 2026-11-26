<?php

namespace App\Enums;

enum AttendanceStatus: string
{
    case Presente = 'presente';
    case Ausente = 'ausente';
    case Atrasado = 'atrasado';
    case Justificado = 'justificado';
}
