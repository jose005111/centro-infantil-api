<?php

namespace App\Models;

use App\Enums\UserProfile;
use App\Policies\AcademicRecordPolicy;
use Database\Factories\AcademicRecordFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $enrollment_id
 * @property string|null $necessidades_especiais
 * @property string|null $observacoes_gerais
 * @property string|null $parecer_final
 * @property int $updated_by
 * @property-read Enrollment|null $enrollment
 * @property-read User|null $updatedBy
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(AcademicRecordPolicy::class)]
#[Fillable([
    'enrollment_id',
    'necessidades_especiais',
    'observacoes_gerais',
    'parecer_final',
    'updated_by',
])]
class AcademicRecord extends Model
{
    /** @use HasFactory<AcademicRecordFactory> */
    use HasFactory;

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        match ($perfil) {
            UserProfile::Gestor->value, UserProfile::Secretaria->value => null,
            UserProfile::Cuidadora->value, UserProfile::Encarregado->value => $query->whereHas('enrollment', function (Builder $enrollmentQuery) use ($user): void {
                Enrollment::applyVisibleToConstraint($enrollmentQuery, $user);
            }),
            default => $query->whereRaw('1 = 0'),
        };

        $query->distinct();
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        self::applyVisibleToConstraint($query, $user);
    }
}
