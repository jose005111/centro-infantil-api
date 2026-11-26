<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Pendente = 'pendente';
    case Activa = 'activa';
    case Cancelada = 'cancelada';
    case Transferida = 'transferida';
    case Concluida = 'concluida';
}
