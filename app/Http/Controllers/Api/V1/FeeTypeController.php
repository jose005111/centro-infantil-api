<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\DeleteFeeType;
use App\Actions\Finance\SaveFeeType;
use App\Http\Controllers\Controller;
use App\Http\Requests\FeeType\StoreFeeTypeRequest;
use App\Http\Requests\FeeType\UpdateFeeTypeRequest;
use App\Http\Resources\FeeTypeResource;
use App\Models\FeeType;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class FeeTypeController extends Controller
{
    public function __construct(
        private readonly SaveFeeType $saveFeeType,
        private readonly DeleteFeeType $deleteFeeType
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', FeeType::class);

        $feeTypes = QueryBuilder::for(FeeType::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::partial('nome'),
                AllowedFilter::exact('categoria'),
                AllowedFilter::exact('e_mensal'),
                AllowedFilter::exact('activo')
            )
            ->allowedSorts('id', 'nome', 'created_at')
            ->defaultSort('-created_at')
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return FeeTypeResource::collection($feeTypes);
    }

    public function store(StoreFeeTypeRequest $request): JsonResponse
    {
        $this->authorize('create', FeeType::class);

        $feeType = $this->saveFeeType->execute($request->validated(), $this->currentUser($request));

        return (new FeeTypeResource($feeType))->response()->setStatusCode(201);
    }

    public function show(Request $request, FeeType $feeType): FeeTypeResource
    {
        $feeType = FeeType::query()
            ->visibleTo($this->currentUser($request))
            ->whereKey($feeType->getKey())
            ->firstOrFail();

        $this->authorize('view', $feeType);

        return new FeeTypeResource($feeType);
    }

    public function update(UpdateFeeTypeRequest $request, FeeType $feeType): FeeTypeResource
    {
        $this->authorize('update', $feeType);

        $updated = $this->saveFeeType->execute($request->validated(), $this->currentUser($request), $feeType);

        return new FeeTypeResource($updated);
    }

    public function destroy(Request $request, FeeType $feeType): JsonResponse
    {
        $this->authorize('delete', $feeType);

        $this->deleteFeeType->execute($feeType, $this->currentUser($request));

        return response()->json(['message' => 'Tipo de emolumento removido.']);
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
