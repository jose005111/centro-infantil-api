<?php

namespace App\Enums;

enum FeeCategory: string
{
    case Matricula = 'matricula';
    case Confirmacao = 'confirmacao';
    case Propina = 'propina';
    case Uniforme = 'uniforme';
    case Outro = 'outro';
}
