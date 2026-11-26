<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Http\Resources\PaymentResource;
use App\Models\Invoice;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class ReportController extends Controller
{
    public function payments(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Payment::class);

        $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
        ], [], [
            'data_inicio' => 'data de inicio',
            'data_fim' => 'data de fim',
        ]);

        $payments = QueryBuilder::for(Payment::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('guardian_id'),
                AllowedFilter::exact('metodo'),
                AllowedFilter::exact('estado'),
                AllowedFilter::exact('data_pagamento'),
                AllowedFilter::callback('data_inicio', fn (Builder $query, mixed $data): mixed => $query->whereDate('data_pagamento', '>=', $data)),
                AllowedFilter::callback('data_fim', fn (Builder $query, mixed $data): mixed => $query->whereDate('data_pagamento', '<=', $data))
            )
            ->allowedSorts('id', 'data_pagamento', 'valor', 'created_at')
            ->defaultSort('-data_pagamento')
            ->with(['guardian', 'allocations.invoice', 'receipt'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return PaymentResource::collection($payments);
    }

    public function debts(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $request->validate([
            'data_inicio' => ['nullable', 'date'],
            'data_fim' => ['nullable', 'date', 'after_or_equal:data_inicio'],
        ], [], [
            'data_inicio' => 'data de inicio',
            'data_fim' => 'data de fim',
        ]);

        $invoices = QueryBuilder::for(Invoice::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('student_id'),
                AllowedFilter::exact('enrollment_id'),
                AllowedFilter::exact('guardian_id'),
                AllowedFilter::exact('estado'),
                AllowedFilter::exact('data_emissao'),
                AllowedFilter::exact('data_vencimento'),
                AllowedFilter::callback('data_inicio', fn (Builder $query, mixed $data): mixed => $query->whereDate('data_emissao', '>=', $data)),
                AllowedFilter::callback('data_fim', fn (Builder $query, mixed $data): mixed => $query->whereDate('data_emissao', '<=', $data))
            )
            ->allowedSorts('id', 'numero', 'data_emissao', 'data_vencimento', 'total', 'created_at')
            ->defaultSort('-data_vencimento')
            ->whereIn('estado', [InvoiceStatus::Emitida, InvoiceStatus::ParcialmentePaga])
            ->with(['student', 'guardian', 'items.feeType', 'allocations.payment'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return InvoiceResource::collection($invoices);
    }

    private function currentUser(Request $request): User
    {
        $user = $request->user();

        if (! $user instanceof User) {
            abort(401, 'Nao autenticado.');
        }

        return $user;
    }
}
