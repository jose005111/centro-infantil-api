<?php

namespace App\Enums;

enum PaymentMethod: string
{
    case Numerario = 'numerario';
    case Transferencia = 'transferencia';
    case Multicaixa = 'multicaixa';
    case Deposito = 'deposito';
    case Outro = 'outro';
}
