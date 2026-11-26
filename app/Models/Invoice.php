<?php

namespace App\Models;

use App\Enums\InvoiceStatus;
use App\Enums\UserProfile;
use App\Policies\InvoicePolicy;
use Database\Factories\InvoiceFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/**
 * @property string $numero
 * @property int $student_id
 * @property int|null $enrollment_id
 * @property int $guardian_id
 * @property Carbon $data_emissao
 * @property Carbon $data_vencimento
 * @property string $total
 * @property InvoiceStatus $estado
 * @property int $issued_by
 * @property int|null $cancelled_by
 * @property Carbon|null $anulada_em
 * @property string|null $motivo_anulacao
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Student|null $student
 * @property-read Enrollment|null $enrollment
 * @property-read Guardian|null $guardian
 * @property-read Collection<int, InvoiceItem> $items
 * @property-read Collection<int, PaymentAllocation> $allocations
 */
#[UsePolicy(InvoicePolicy::class)]
#[Fillable([
    'numero',
    'student_id',
    'enrollment_id',
    'guardian_id',
    'data_emissao',
    'data_vencimento',
    'total',
    'estado',
    'issued_by',
    'cancelled_by',
    'anulada_em',
    'motivo_anulacao',
])]
class Invoice extends Model
{
    /** @use HasFactory<InvoiceFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data_emissao' => 'date',
            'data_vencimento' => 'date',
            'total' => 'decimal:2',
            'estado' => InvoiceStatus::class,
            'anulada_em' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public static function applyVisibleToConstraint(Builder $query, User $user): void
    {
        $perfil = $user->getRawOriginal('perfil');

        if (in_array($perfil, [UserProfile::Gestor->value, UserProfile::Secretaria->value], true)) {
            return;
        }

        if ($perfil === UserProfile::Encarregado->value) {
            $query->whereHas('student.guardianLinks', function (Builder $guardianLinkQuery) use ($user): void {
                $guardianLinkQuery->where('pode_consultar', true)
                    ->whereHas('guardian', function (Builder $guardianQuery) use ($user): void {
                        $guardianQuery->where('user_id', $user->getKey());
                    });
            });

            return;
        }

        $query->whereRaw('1 = 0');
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        self::applyVisibleToConstraint($query, $user);
    }
}
