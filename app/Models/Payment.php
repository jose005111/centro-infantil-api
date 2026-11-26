<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\UserProfile;
use App\Policies\PaymentPolicy;
use Database\Factories\PaymentFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int|null $guardian_id
 * @property Carbon $data_pagamento
 * @property string $valor
 * @property PaymentMethod $metodo
 * @property string|null $referencia
 * @property string|null $comprovativo_caminho
 * @property PaymentStatus $estado
 * @property int $received_by
 * @property int|null $cancelled_by
 * @property Carbon|null $anulado_em
 * @property string|null $motivo_anulacao
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Guardian|null $guardian
 * @property-read Receipt|null $receipt
 * @property-read Collection<int, PaymentAllocation> $allocations
 */
#[UsePolicy(PaymentPolicy::class)]
#[Fillable([
    'guardian_id',
    'data_pagamento',
    'valor',
    'metodo',
    'referencia',
    'comprovativo_caminho',
    'estado',
    'received_by',
    'cancelled_by',
    'anulado_em',
    'motivo_anulacao',
])]
class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'data_pagamento' => 'date',
            'valor' => 'decimal:2',
            'metodo' => PaymentMethod::class,
            'estado' => PaymentStatus::class,
            'anulado_em' => 'datetime',
        ];
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(Guardian::class);
    }

    public function receivedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'received_by');
    }

    public function cancelledBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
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
            $query->whereHas('allocations.invoice', function (Builder $invoiceQuery) use ($user): void {
                Invoice::applyVisibleToConstraint($invoiceQuery, $user);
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
