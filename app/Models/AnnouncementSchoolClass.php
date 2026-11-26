<?php

namespace App\Models;

use Database\Factories\AnnouncementSchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $announcement_id
 * @property int $school_class_id
 * @property-read Announcement|null $announcement
 * @property-read SchoolClass|null $schoolClass
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['announcement_id', 'school_class_id'])]
class AnnouncementSchoolClass extends Model
{
    /** @use HasFactory<AnnouncementSchoolClassFactory> */
    use HasFactory;

    protected $table = 'announcement_school_class';

    public function announcement(): BelongsTo
    {
        return $this->belongsTo(Announcement::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }
}
