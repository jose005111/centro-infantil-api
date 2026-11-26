<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentAllocationResource;
use App\Models\PaymentAllocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PaymentAllocationController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', PaymentAllocation::class);

        $allocations = QueryBuilder::for(PaymentAllocation::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('payment_id'),
                AllowedFilter::exact('invoice_id')
            )
            ->allowedSorts('id', 'valor', 'created_at')
            ->defaultSort('-created_at')
            ->with(['invoice', 'payment'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return PaymentAllocationResource::collection($allocations);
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
