<?php

namespace App\Models;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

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

    public function paymentAllocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function invoices(): BelongsToMany
    {
        return $this->belongsToMany(Invoice::class, 'payment_allocations')
            ->using(PaymentAllocation::class)
            ->withPivot(['id', 'valor'])
            ->withTimestamps();
    }

    public function receipt(): HasOne
    {
        return $this->hasOne(Receipt::class);
    }
}
