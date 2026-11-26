<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\CancelInvoice;
use App\Actions\Finance\CreateInvoice;
use App\Actions\Finance\GenerateTuitions;
use App\Actions\Finance\UpdateInvoice;
use App\Http\Controllers\Controller;
use App\Http\Requests\Invoice\CancelInvoiceRequest;
use App\Http\Requests\Invoice\GenerateTuitionsRequest;
use App\Http\Requests\Invoice\StoreInvoiceRequest;
use App\Http\Requests\Invoice\UpdateInvoiceRequest;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class InvoiceController extends Controller
{
    public function __construct(
        private readonly CreateInvoice $createInvoice,
        private readonly UpdateInvoice $updateInvoice,
        private readonly CancelInvoice $cancelInvoice,
        private readonly GenerateTuitions $generateTuitions
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Invoice::class);

        $invoices = QueryBuilder::for(Invoice::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('student_id'),
                AllowedFilter::exact('enrollment_id'),
                AllowedFilter::exact('guardian_id'),
                AllowedFilter::exact('estado'),
                AllowedFilter::exact('data_emissao'),
                AllowedFilter::exact('data_vencimento')
            )
            ->allowedSorts('id', 'numero', 'data_emissao', 'data_vencimento', 'total', 'created_at')
            ->defaultSort('-created_at')
            ->with(['student', 'guardian', 'items.feeType', 'allocations.payment'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return InvoiceResource::collection($invoices);
    }

    public function store(StoreInvoiceRequest $request): JsonResponse
    {
        $this->authorize('create', Invoice::class);

        $invoice = $this->createInvoice->execute($request->validated(), $this->currentUser($request));

        return (new InvoiceResource($invoice->loadMissing(['student', 'guardian', 'allocations.payment'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Invoice $invoice): InvoiceResource
    {
        $invoice = Invoice::query()
            ->visibleTo($this->currentUser($request))
            ->with(['student', 'guardian', 'enrollment', 'items.feeType', 'allocations.payment'])
            ->whereKey($invoice->getKey())
            ->firstOrFail();

        $this->authorize('view', $invoice);

        return new InvoiceResource($invoice);
    }

    public function update(UpdateInvoiceRequest $request, Invoice $invoice): InvoiceResource
    {
        $this->authorize('update', $invoice);

        $updated = $this->updateInvoice->execute($invoice, $request->validated(), $this->currentUser($request));

        return new InvoiceResource($updated->loadMissing(['student', 'guardian', 'items.feeType', 'allocations.payment']));
    }

    public function destroy(Request $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('delete', $invoice);

        $this->cancelInvoice->execute($invoice, 'Anulacao via eliminacao.', $this->currentUser($request));

        return response()->json(['message' => 'Factura anulada.']);
    }

    public function cancel(CancelInvoiceRequest $request, Invoice $invoice): JsonResponse
    {
        $this->authorize('cancel', $invoice);

        $data = $request->validated();
        $this->cancelInvoice->execute($invoice, $data['motivo_anulacao'], $this->currentUser($request));

        return response()->json(['message' => 'Factura anulada.']);
    }

    public function generateTuitions(GenerateTuitionsRequest $request): JsonResponse
    {
        $this->authorize('generateTuitions', Invoice::class);

        $resultado = $this->generateTuitions->execute(
            $request->integer('academic_year_id') ?: null,
            $request->input('mes_referencia'),
            $this->currentUser($request)
        );

        return response()->json(['message' => 'Propinas processadas.', 'dados' => $resultado]);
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
