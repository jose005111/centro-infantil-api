<?php

namespace App\Enums;

enum PaymentStatus: string
{
    case Confirmado = 'confirmado';
    case Anulado = 'anulado';
}
