<?php

namespace App\Models;

use App\Enums\LateFeeType;
use App\Policies\InvoiceItemPolicy;
use Database\Factories\InvoiceItemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\UsePolicy;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $invoice_id
 * @property int $fee_type_id
 * @property int|null $late_fee_rule_id
 * @property string $descricao
 * @property Carbon|null $mes_referencia
 * @property string|null $chave_cobranca
 * @property int $quantidade
 * @property string $valor_unitario
 * @property string $desconto
 * @property string|null $motivo_desconto
 * @property string $multa
 * @property string $total
 * @property LateFeeType|string|null $multa_tipo
 * @property string|null $multa_taxa
 * @property Carbon|null $multa_aplicada_em
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Invoice|null $invoice
 * @property-read FeeType|null $feeType
 */
#[UsePolicy(InvoiceItemPolicy::class)]
#[Fillable([
    'invoice_id',
    'fee_type_id',
    'late_fee_rule_id',
    'descricao',
    'mes_referencia',
    'chave_cobranca',
    'quantidade',
    'valor_unitario',
    'desconto',
    'motivo_desconto',
    'multa',
    'total',
    'multa_tipo',
    'multa_taxa',
    'multa_aplicada_em',
])]
class InvoiceItem extends Model
{
    /** @use HasFactory<InvoiceItemFactory> */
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
            'multa_taxa' => 'decimal:2',
            'multa_aplicada_em' => 'datetime',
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

    public function lateFeeRule(): BelongsTo
    {
        return $this->belongsTo(LateFeeRule::class);
    }

    #[Scope]
    protected function visibleTo(Builder $query, User $user): void
    {
        $query->whereHas('invoice', function (Builder $invoiceQuery) use ($user): void {
            Invoice::applyVisibleToConstraint($invoiceQuery, $user);
        });
    }
}
