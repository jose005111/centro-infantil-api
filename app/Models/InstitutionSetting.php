<?php

namespace App\Models;

use App\Policies\InstitutionSettingPolicy;
use Database\Factories\InstitutionSettingFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[UsePolicy(InstitutionSettingPolicy::class)]
#[Fillable(['nome', 'nif', 'morada', 'telefone', 'email', 'logo_caminho'])]
class InstitutionSetting extends Model
{
    /** @use HasFactory<InstitutionSettingFactory> */
    use HasFactory;
}
