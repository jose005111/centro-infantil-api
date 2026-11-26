<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Grading\DeleteGradingScaleLevel;
use App\Actions\Grading\SaveGradingScaleLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Grading\StoreGradingScaleLevelRequest;
use App\Http\Requests\Grading\UpdateGradingScaleLevelRequest;
use App\Http\Resources\GradingScaleLevelResource;
use App\Models\GradingScaleLevel;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class GradingScaleLevelController extends Controller
{
    public function __construct(
        private readonly SaveGradingScaleLevel $saveGradingScaleLevel,
        private readonly DeleteGradingScaleLevel $deleteGradingScaleLevel
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', GradingScaleLevel::class);

        $niveis = QueryBuilder::for(GradingScaleLevel::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(AllowedFilter::exact('grading_scale_id'), AllowedFilter::exact('designacao'))
            ->allowedSorts('id', 'designacao', 'valor_minimo', 'created_at')
            ->defaultSort('valor_minimo')
            ->with('gradingScale')
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return GradingScaleLevelResource::collection($niveis);
    }

    public function store(StoreGradingScaleLevelRequest $request): JsonResponse
    {
        $nivel = $this->saveGradingScaleLevel->execute($request->validated(), null, $this->currentUser($request));

        return (new GradingScaleLevelResource($nivel->loadMissing('gradingScale')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, GradingScaleLevel $gradingScaleLevel): GradingScaleLevelResource
    {
        $nivel = $this->findVisible($request, $gradingScaleLevel);
        $this->authorize('view', $nivel);

        return new GradingScaleLevelResource($nivel);
    }

    public function update(UpdateGradingScaleLevelRequest $request, GradingScaleLevel $gradingScaleLevel): GradingScaleLevelResource
    {
        $nivel = $this->saveGradingScaleLevel->execute($request->validated(), $gradingScaleLevel, $this->currentUser($request));

        return new GradingScaleLevelResource($nivel->loadMissing('gradingScale'));
    }

    public function destroy(Request $request, GradingScaleLevel $gradingScaleLevel): JsonResponse
    {
        $this->authorize('delete', $gradingScaleLevel);
        $this->deleteGradingScaleLevel->execute($gradingScaleLevel, $this->currentUser($request));

        return response()->json(['message' => 'Nivel removido.']);
    }

    private function findVisible(Request $request, GradingScaleLevel $gradingScaleLevel): GradingScaleLevel
    {
        return GradingScaleLevel::query()
            ->visibleTo($this->currentUser($request))
            ->with('gradingScale')
            ->whereKey($gradingScaleLevel->getKey())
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
