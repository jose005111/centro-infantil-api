<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'enrollment_id',
    'data',
    'presenca',
    'participacao',
    'comportamento',
    'alimentacao',
    'descanso',
    'actividades',
    'observacoes',
    'visivel_encarregado',
    'recorded_by',
])]
class DailyRecord extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'presenca' => AttendanceStatus::class,
            'visivel_encarregado' => 'boolean',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
