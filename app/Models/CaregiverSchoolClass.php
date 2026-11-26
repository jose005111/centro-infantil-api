<?php

namespace App\Models;

use Database\Factories\CaregiverSchoolClassFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $caregiver_id
 * @property int $school_class_id
 * @property bool $e_responsavel
 * @property Carbon $data_inicio
 * @property Carbon|null $data_fim
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[Fillable(['caregiver_id', 'school_class_id', 'e_responsavel', 'data_inicio', 'data_fim'])]
class CaregiverSchoolClass extends Model
{
    /** @use HasFactory<CaregiverSchoolClassFactory> */
    use HasFactory;

    protected $table = 'caregiver_school_class';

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
