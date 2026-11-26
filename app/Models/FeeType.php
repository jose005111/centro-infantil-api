<?php

namespace App\Models;

use App\Enums\FeeCategory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['nome', 'categoria', 'e_mensal', 'activo'])]
class FeeType extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'categoria' => FeeCategory::class,
            'e_mensal' => 'boolean',
            'activo' => 'boolean',
        ];
    }

    public function feePrices(): HasMany
    {
        return $this->hasMany(FeePrice::class);
    }

    public function invoiceItems(): HasMany
    {
        return $this->hasMany(InvoiceItem::class);
    }
}
