<?php

namespace App\Models;

use App\Enums\CaregiverFunction;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'nome_completo',
    'numero_documento',
    'telefone',
    'morada',
    'funcao',
    'activo',
])]
class Caregiver extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'funcao' => CaregiverFunction::class,
            'activo' => 'boolean',
        ];
    }

    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'caregiver_school_class')
            ->using(CaregiverSchoolClass::class)
            ->withPivot(['id', 'e_responsavel', 'data_inicio', 'data_fim'])
            ->withTimestamps();
    }

    public function caregiverSchoolClasses(): HasMany
    {
        return $this->hasMany(CaregiverSchoolClass::class);
    }
}
