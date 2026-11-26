<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['nome', 'nif', 'morada', 'telefone', 'email', 'logo_caminho'])]
class InstitutionSetting extends Model
{
    use HasFactory;
}
