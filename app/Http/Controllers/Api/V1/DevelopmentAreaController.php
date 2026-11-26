<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\DevelopmentArea\StoreDevelopmentAreaRequest;
use App\Http\Requests\DevelopmentArea\UpdateDevelopmentAreaRequest;
use App\Http\Resources\DevelopmentAreaResource;
use App\Models\DevelopmentArea;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class DevelopmentAreaController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DevelopmentArea::class);

        $areas = QueryBuilder::for(DevelopmentArea::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(AllowedFilter::exact('nome'), AllowedFilter::exact('activo'))
            ->allowedSorts('id', 'nome', 'created_at')
            ->defaultSort('nome')
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return DevelopmentAreaResource::collection($areas);
    }

    public function store(StoreDevelopmentAreaRequest $request): JsonResponse
    {
        $area = DevelopmentArea::query()->create($request->validated());

        return (new DevelopmentAreaResource($area->refresh()))->response()->setStatusCode(201);
    }

    public function show(Request $request, DevelopmentArea $developmentArea): DevelopmentAreaResource
    {
        $area = $this->findVisible($request, $developmentArea);
        $this->authorize('view', $area);

        return new DevelopmentAreaResource($area);
    }

    public function update(UpdateDevelopmentAreaRequest $request, DevelopmentArea $developmentArea): DevelopmentAreaResource
    {
        $developmentArea->update($request->validated());

        return new DevelopmentAreaResource($developmentArea->refresh());
    }

    public function destroy(Request $request, DevelopmentArea $developmentArea): JsonResponse
    {
        $this->authorize('delete', $developmentArea);
        $developmentArea->delete();

        return response()->json(['message' => 'Area de desenvolvimento removida.']);
    }

    private function findVisible(Request $request, DevelopmentArea $developmentArea): DevelopmentArea
    {
        return DevelopmentArea::query()
            ->visibleTo($this->currentUser($request))
            ->whereKey($developmentArea->getKey())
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
