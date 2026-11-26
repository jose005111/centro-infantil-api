<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable([
    'numero_processo',
    'nome_completo',
    'data_nascimento',
    'genero',
    'naturalidade',
    'nacionalidade',
    'numero_documento',
    'morada',
    'foto_caminho',
    'grupo_sanguineo',
    'alergias',
    'observacoes_saude',
    'contacto_emergencia_nome',
    'contacto_emergencia_telefone',
])]
class Student extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'data_nascimento' => 'date',
        ];
    }

    public function guardians(): BelongsToMany
    {
        return $this->belongsToMany(Guardian::class, 'guardian_student')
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

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }

    public function issuedDocuments(): HasMany
    {
        return $this->hasMany(IssuedDocument::class);
    }
}
