<?php

namespace App\Enums;

enum EnrollmentStatus: string
{
    case Pendente = 'pendente';
    case Activa = 'activa';
    case Cancelada = 'cancelada';
    case Transferida = 'transferida';
    case Concluida = 'concluida';

    public function label(): string
    {
        return match ($this) {
            self::Pendente => 'Pendente',
            self::Activa => 'Activa',
            self::Cancelada => 'Cancelada',
            self::Transferida => 'Transferida',
            self::Concluida => 'Concluida',
        };
    }
}
