<?php

namespace App\Models;

use App\Enums\DevelopmentLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'enrollment_id',
    'development_area_id',
    'periodo',
    'data_avaliacao',
    'nivel',
    'observacao',
    'visivel_encarregado',
    'recorded_by',
])]
class DevelopmentAssessment extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data_avaliacao' => 'date',
            'nivel' => DevelopmentLevel::class,
            'visivel_encarregado' => 'boolean',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function developmentArea(): BelongsTo
    {
        return $this->belongsTo(DevelopmentArea::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
