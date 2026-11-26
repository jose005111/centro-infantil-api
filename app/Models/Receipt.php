<?php

namespace App\Models;

use App\Policies\ReceiptPolicy;
use Database\Factories\ReceiptFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $payment_id
 * @property string $numero
 * @property Carbon $emitido_em
 * @property int $issued_by
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Payment|null $payment
 */
#[UsePolicy(ReceiptPolicy::class)]
#[Fillable(['payment_id', 'numero', 'emitido_em', 'issued_by'])]
class Receipt extends Model
{
    /** @use HasFactory<ReceiptFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'emitido_em' => 'datetime',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function issuedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereHas('payment', function (Builder $paymentQuery) use ($user): void {
            Payment::applyVisibleToConstraint($paymentQuery, $user);
        });
    }
}
