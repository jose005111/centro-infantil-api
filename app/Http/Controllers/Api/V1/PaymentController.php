<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\CancelPayment;
use App\Actions\Finance\CreatePayment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Payment\CancelPaymentRequest;
use App\Http\Requests\Payment\StorePaymentRequest;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class PaymentController extends Controller
{
    public function __construct(
        private readonly CreatePayment $createPayment,
        private readonly CancelPayment $cancelPayment
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Payment::class);

        $payments = QueryBuilder::for(Payment::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('guardian_id'),
                AllowedFilter::exact('metodo'),
                AllowedFilter::exact('estado'),
                AllowedFilter::exact('data_pagamento')
            )
            ->allowedSorts('id', 'data_pagamento', 'valor', 'created_at')
            ->defaultSort('-created_at')
            ->with(['guardian', 'allocations.invoice', 'receipt'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return PaymentResource::collection($payments);
    }

    public function store(StorePaymentRequest $request): JsonResponse
    {
        $payment = $this->createPayment->execute($request->validated(), $this->currentUser($request));

        return (new PaymentResource($payment->loadMissing(['guardian', 'allocations.invoice', 'receipt'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Payment $payment): PaymentResource
    {
        $payment = Payment::query()
            ->visibleTo($this->currentUser($request))
            ->with(['guardian', 'allocations.invoice', 'receipt'])
            ->whereKey($payment->getKey())
            ->firstOrFail();

        $this->authorize('view', $payment);

        return new PaymentResource($payment);
    }

    public function cancel(CancelPaymentRequest $request, Payment $payment): JsonResponse
    {
        $data = $request->validated();
        $this->cancelPayment->execute($payment, $data['motivo_anulacao'], $this->currentUser($request));

        return response()->json(['message' => 'Pagamento anulado.']);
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
