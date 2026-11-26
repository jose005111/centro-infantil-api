<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\DeleteFeePrice;
use App\Actions\Finance\SaveFeePrice;
use App\Http\Controllers\Controller;
use App\Http\Requests\FeePrice\StoreFeePriceRequest;
use App\Http\Requests\FeePrice\UpdateFeePriceRequest;
use App\Http\Resources\FeePriceResource;
use App\Models\FeePrice;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class FeePriceController extends Controller
{
    public function __construct(
        private readonly SaveFeePrice $saveFeePrice,
        private readonly DeleteFeePrice $deleteFeePrice
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', FeePrice::class);

        $prices = QueryBuilder::for(FeePrice::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('fee_type_id'),
                AllowedFilter::exact('academic_year_id'),
                AllowedFilter::exact('grade_level_id')
            )
            ->allowedSorts('id', 'valor', 'created_at')
            ->defaultSort('-created_at')
            ->with(['feeType', 'academicYear', 'gradeLevel'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return FeePriceResource::collection($prices);
    }

    public function store(StoreFeePriceRequest $request): JsonResponse
    {
        $this->authorize('create', FeePrice::class);

        $price = $this->saveFeePrice->execute($request->validated(), $this->currentUser($request));

        return (new FeePriceResource($price->loadMissing(['feeType', 'academicYear', 'gradeLevel'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, FeePrice $feePrice): FeePriceResource
    {
        $feePrice = FeePrice::query()
            ->visibleTo($this->currentUser($request))
            ->with(['feeType', 'academicYear', 'gradeLevel'])
            ->whereKey($feePrice->getKey())
            ->firstOrFail();

        $this->authorize('view', $feePrice);

        return new FeePriceResource($feePrice);
    }

    public function update(UpdateFeePriceRequest $request, FeePrice $feePrice): FeePriceResource
    {
        $this->authorize('update', $feePrice);

        $updated = $this->saveFeePrice->execute($request->validated(), $this->currentUser($request), $feePrice);

        return new FeePriceResource($updated->loadMissing(['feeType', 'academicYear', 'gradeLevel']));
    }

    public function destroy(Request $request, FeePrice $feePrice): JsonResponse
    {
        $this->authorize('delete', $feePrice);

        $this->deleteFeePrice->execute($feePrice, $this->currentUser($request));

        return response()->json(['message' => 'Preco removido.']);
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
