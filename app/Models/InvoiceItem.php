<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'invoice_id',
    'fee_type_id',
    'descricao',
    'mes_referencia',
    'chave_cobranca',
    'quantidade',
    'valor_unitario',
    'desconto',
    'multa',
    'total',
])]
class InvoiceItem extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'mes_referencia' => 'date',
            'quantidade' => 'integer',
            'valor_unitario' => 'decimal:2',
            'desconto' => 'decimal:2',
            'multa' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    public function feeType(): BelongsTo
    {
        return $this->belongsTo(FeeType::class);
    }
}
