<?php

namespace App\Models;

use App\Enums\LateFeeType;
use App\Enums\UserProfile;
use App\Policies\LateFeeRulePolicy;
use Database\Factories\LateFeeRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property int $academic_year_id
 * @property int|null $grade_level_id
 * @property LateFeeType $tipo
 * @property string $valor
 * @property int $dias_tolerancia
 * @property bool $activo
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read AcademicYear|null $academicYear
 * @property-read GradeLevel|null $gradeLevel
 */
#[UsePolicy(LateFeeRulePolicy::class)]
#[Fillable([
    'academic_year_id',
    'grade_level_id',
    'tipo',
    'valor',
    'dias_tolerancia',
    'activo',
])]
class LateFeeRule extends Model
{
    /** @use HasFactory<LateFeeRuleFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'tipo' => LateFeeType::class,
            'valor' => 'decimal:2',
            'dias_tolerancia' => 'integer',
            'activo' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function gradeLevel(): BelongsTo
    {
        return $this->belongsTo(GradeLevel::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        $query->whereRaw('1 = 0');
    }
}
