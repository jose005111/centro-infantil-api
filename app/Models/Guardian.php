<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'user_id',
    'nome_completo',
    'tipo_documento',
    'numero_documento',
    'telefone',
    'telefone_alternativo',
    'email',
    'morada',
    'profissao',
    'local_trabalho',
])]
class Guardian extends Model
{
    use HasFactory, SoftDeletes;

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function students(): BelongsToMany
    {
        return $this->belongsToMany(Student::class, 'guardian_student')
            ->using(GuardianStudent::class)
            ->withPivot([
                'id',
                'parentesco',
                'e_principal',
                'e_responsavel_financeiro',
                'pode_levantar_aluno',
                'pode_consultar',
            ])
            ->withTimestamps();
    }

    public function guardianStudents(): HasMany
    {
        return $this->hasMany(GuardianStudent::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }
}
