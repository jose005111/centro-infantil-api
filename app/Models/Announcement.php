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
    'conteudo',
    'para_todos',
    'publicado_em',
    'expira_em',
    'created_by',
])]
class Announcement extends Model
{
    use HasFactory, SoftDeletes;

    protected function casts(): array
    {
        return [
            'para_todos' => 'boolean',
            'publicado_em' => 'datetime',
            'expira_em' => 'datetime',
        ];
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function schoolClasses(): BelongsToMany
    {
        return $this->belongsToMany(SchoolClass::class, 'announcement_school_class')
            ->using(AnnouncementSchoolClass::class)
            ->withTimestamps();
    }

    public function announcementSchoolClasses(): HasMany
    {
        return $this->hasMany(AnnouncementSchoolClass::class);
    }
}
