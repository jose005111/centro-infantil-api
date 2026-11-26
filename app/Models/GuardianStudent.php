<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Table('guardian_student', incrementing: true, timestamps: true)]
#[Fillable([
    'guardian_id',
    'student_id',
    'parentesco',
    'e_principal',
    'e_responsavel_financeiro',
    'pode_levantar_aluno',
    'pode_consultar',
])]
class GuardianStudent extends Pivot
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'e_principal' => 'boolean',
            'e_responsavel_financeiro' => 'boolean',
            'pode_levantar_aluno' => 'boolean',
            'pode_consultar' => 'boolean',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
