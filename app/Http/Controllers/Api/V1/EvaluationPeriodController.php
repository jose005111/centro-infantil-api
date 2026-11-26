<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Grading\DeleteEvaluationPeriod;
use App\Actions\Grading\SaveEvaluationPeriod;
use App\Http\Controllers\Controller;
use App\Http\Requests\Grading\StoreEvaluationPeriodRequest;
use App\Http\Requests\Grading\UpdateEvaluationPeriodRequest;
use App\Http\Resources\EvaluationPeriodResource;
use App\Models\EvaluationPeriod;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class EvaluationPeriodController extends Controller
{
    public function __construct(
        private readonly SaveEvaluationPeriod $saveEvaluationPeriod,
        private readonly DeleteEvaluationPeriod $deleteEvaluationPeriod
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', EvaluationPeriod::class);

        $periodos = QueryBuilder::for(EvaluationPeriod::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('academic_year_id'),
                AllowedFilter::exact('nome'),
                AllowedFilter::exact('ordem')
            )
            ->allowedSorts('id', 'nome', 'ordem', 'data_inicio', 'created_at')
            ->defaultSort('ordem')
            ->with('academicYear')
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return EvaluationPeriodResource::collection($periodos);
    }

    public function store(StoreEvaluationPeriodRequest $request): JsonResponse
    {
        $periodo = $this->saveEvaluationPeriod->execute($request->validated(), null, $this->currentUser($request));

        return (new EvaluationPeriodResource($periodo->loadMissing('academicYear')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, EvaluationPeriod $evaluationPeriod): EvaluationPeriodResource
    {
        $periodo = $this->findVisible($request, $evaluationPeriod);
        $this->authorize('view', $periodo);

        return new EvaluationPeriodResource($periodo);
    }

    public function update(UpdateEvaluationPeriodRequest $request, EvaluationPeriod $evaluationPeriod): EvaluationPeriodResource
    {
        $periodo = $this->saveEvaluationPeriod->execute($request->validated(), $evaluationPeriod, $this->currentUser($request));

        return new EvaluationPeriodResource($periodo->loadMissing('academicYear'));
    }

    public function destroy(Request $request, EvaluationPeriod $evaluationPeriod): JsonResponse
    {
        $this->authorize('delete', $evaluationPeriod);
        $this->deleteEvaluationPeriod->execute($evaluationPeriod, $this->currentUser($request));

        return response()->json(['message' => 'Periodo removido.']);
    }

    private function findVisible(Request $request, EvaluationPeriod $evaluationPeriod): EvaluationPeriod
    {
        return EvaluationPeriod::query()
            ->visibleTo($this->currentUser($request))
            ->with('academicYear')
            ->whereKey($evaluationPeriod->getKey())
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
