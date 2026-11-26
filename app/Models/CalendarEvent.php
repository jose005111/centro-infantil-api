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
    'titulo',
    'descricao',
    'inicio_em',
    'fim_em',
    'local',
    'para_todos',
    'publicado_em',
    'created_by',
])]
class CalendarEvent extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'inicio_em' => 'datetime',
            'fim_em' => 'datetime',
            'para_todos' => 'boolean',
            'publicado_em' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'calendar_event_school_class')
            ->using(CalendarEventSchoolClass::class)
            ->withTimestamps();
    }

    public function calendarEventSchoolClasses(): HasMany
    {
        return $this->hasMany(CalendarEventSchoolClass::class);
    }
}
