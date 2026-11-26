<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Grading\DeleteGradingScale;
use App\Actions\Grading\SaveGradingScale;
use App\Http\Controllers\Controller;
use App\Http\Requests\Grading\StoreGradingScaleRequest;
use App\Http\Requests\Grading\UpdateGradingScaleRequest;
use App\Http\Resources\GradingScaleResource;
use App\Models\GradingScale;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class GradingScaleController extends Controller
{
    public function __construct(
        private readonly SaveGradingScale $saveGradingScale,
        private readonly DeleteGradingScale $deleteGradingScale
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', GradingScale::class);

        $escalas = QueryBuilder::for(GradingScale::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('academic_year_id'),
                AllowedFilter::exact('nome'),
                AllowedFilter::exact('activo')
            )
            ->allowedSorts('id', 'nome', 'valor_minimo', 'valor_maximo', 'created_at')
            ->defaultSort('-created_at')
            ->with(['academicYear', 'levels'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return GradingScaleResource::collection($escalas);
    }

    public function store(StoreGradingScaleRequest $request): JsonResponse
    {
        $escala = $this->saveGradingScale->execute($request->validated(), null, $this->currentUser($request));

        return (new GradingScaleResource($escala->loadMissing(['academicYear', 'levels'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, GradingScale $gradingScale): GradingScaleResource
    {
        $escala = $this->findVisible($request, $gradingScale);
        $this->authorize('view', $escala);

        return new GradingScaleResource($escala);
    }

    public function update(UpdateGradingScaleRequest $request, GradingScale $gradingScale): GradingScaleResource
    {
        $escala = $this->saveGradingScale->execute($request->validated(), $gradingScale, $this->currentUser($request));

        return new GradingScaleResource($escala->loadMissing(['academicYear', 'levels']));
    }

    public function destroy(Request $request, GradingScale $gradingScale): JsonResponse
    {
        $this->authorize('delete', $gradingScale);
        $this->deleteGradingScale->execute($gradingScale, $this->currentUser($request));

        return response()->json(['message' => 'Escala removida.']);
    }

    private function findVisible(Request $request, GradingScale $gradingScale): GradingScale
    {
        return GradingScale::query()
            ->visibleTo($this->currentUser($request))
            ->with(['academicYear', 'levels'])
            ->whereKey($gradingScale->getKey())
            ->firstOrFail();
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
