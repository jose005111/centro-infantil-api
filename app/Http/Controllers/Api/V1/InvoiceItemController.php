<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\ApplyDiscount;
use App\Http\Controllers\Controller;
use App\Http\Requests\InvoiceItem\ApplyDiscountRequest;
use App\Http\Resources\InvoiceItemResource;
use App\Models\InvoiceItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class InvoiceItemController extends Controller
{
    public function __construct(private readonly ApplyDiscount $applyDiscount) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', InvoiceItem::class);

        $items = QueryBuilder::for(InvoiceItem::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('invoice_id'),
                AllowedFilter::exact('fee_type_id'),
                AllowedFilter::partial('descricao'),
                AllowedFilter::exact('mes_referencia')
            )
            ->allowedSorts('id', 'descricao', 'total', 'created_at')
            ->defaultSort('-created_at')
            ->with(['invoice', 'feeType'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return InvoiceItemResource::collection($items);
    }

    public function show(Request $request, InvoiceItem $invoiceItem): InvoiceItemResource
    {
        $invoiceItem = InvoiceItem::query()
            ->visibleTo($this->currentUser($request))
            ->with(['invoice', 'feeType'])
            ->whereKey($invoiceItem->getKey())
            ->firstOrFail();

        $this->authorize('view', $invoiceItem);

        return new InvoiceItemResource($invoiceItem);
    }

    public function applyDiscount(ApplyDiscountRequest $request, InvoiceItem $invoiceItem): JsonResponse
    {
        $data = $request->validated();
        $updated = $this->applyDiscount->execute($invoiceItem, $data, $this->currentUser($request));

        return response()->json([
            'message' => 'Desconto aplicado.',
            'dados' => new InvoiceItemResource($updated->loadMissing(['invoice', 'feeType'])),
        ]);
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
