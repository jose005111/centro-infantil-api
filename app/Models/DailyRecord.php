<?php

namespace App\Models;

use App\Enums\AttendanceStatus;
use App\Enums\UserProfile;
use App\Policies\DailyRecordPolicy;
use Database\Factories\DailyRecordFactory;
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
 * @property Carbon $data
 * @property AttendanceStatus $presenca
 * @property string|null $participacao
 * @property string|null $comportamento
 * @property string|null $alimentacao
 * @property string|null $descanso
 * @property string|null $actividades
 * @property string|null $observacoes
 * @property int $recorded_by
 * @property-read Enrollment|null $enrollment
 * @property-read User|null $recordedBy
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
#[UsePolicy(DailyRecordPolicy::class)]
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
    'recorded_by',
])]
class DailyRecord extends Model
{
    /** @use HasFactory<DailyRecordFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data' => 'date',
            'presenca' => AttendanceStatus::class,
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
