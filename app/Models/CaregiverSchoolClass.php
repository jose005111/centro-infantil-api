<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\Pivot;

#[Table('caregiver_school_class', incrementing: true, timestamps: true)]
#[Fillable([
    'caregiver_id',
    'school_class_id',
    'e_responsavel',
    'data_inicio',
    'data_fim',
])]
class CaregiverSchoolClass extends Pivot
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'e_responsavel' => 'boolean',
            'data_inicio' => 'date',
            'data_fim' => 'date',
        ];
    }

    public function caregiver(): BelongsTo
    {
        return $this->belongsTo(Caregiver::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
