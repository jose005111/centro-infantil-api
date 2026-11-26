<?php

namespace App\Models;

use App\Policies\PaymentAllocationPolicy;
use Database\Factories\PaymentAllocationFactory;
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
 * @property int $invoice_id
 * @property string $valor
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Payment|null $payment
 * @property-read Invoice|null $invoice
 */
#[UsePolicy(PaymentAllocationPolicy::class)]
#[Fillable(['payment_id', 'invoice_id', 'valor'])]
class PaymentAllocation extends Model
{
    /** @use HasFactory<PaymentAllocationFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'valor' => 'decimal:2',
        ];
    }

    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereHas('invoice', function (Builder $invoiceQuery) use ($user): void {
            Invoice::applyVisibleToConstraint($invoiceQuery, $user);
        });
    }
}
