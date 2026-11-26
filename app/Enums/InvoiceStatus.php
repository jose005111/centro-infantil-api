<?php

namespace App\Enums;

enum InvoiceStatus: string
{
    case Emitida = 'emitida';
    case ParcialmentePaga = 'parcialmente_paga';
    case Paga = 'paga';
    case Anulada = 'anulada';
}
