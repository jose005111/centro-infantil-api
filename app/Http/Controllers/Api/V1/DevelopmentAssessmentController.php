<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Assessments\SaveDevelopmentAssessment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Assessment\StoreDevelopmentAssessmentRequest;
use App\Http\Requests\Assessment\UpdateDevelopmentAssessmentRequest;
use App\Http\Resources\DevelopmentAssessmentResource;
use App\Models\DevelopmentAssessment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class DevelopmentAssessmentController extends Controller
{
    private const RELACOES = [
        'enrollment',
        'developmentArea',
        'evaluationPeriod',
        'gradingScale',
        'gradingScaleLevel',
        'recordedBy',
    ];

    public function __construct(private readonly SaveDevelopmentAssessment $saveDevelopmentAssessment) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DevelopmentAssessment::class);

        $avaliacoes = QueryBuilder::for(DevelopmentAssessment::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('enrollment_id'),
                AllowedFilter::exact('development_area_id'),
                AllowedFilter::exact('evaluation_period_id'),
                AllowedFilter::exact('grading_scale_id'),
                AllowedFilter::exact('grading_scale_level_id'),
                AllowedFilter::exact('data_avaliacao')
            )
            ->allowedSorts('id', 'valor', 'data_avaliacao', 'created_at')
            ->defaultSort('-created_at')
            ->with(self::RELACOES)
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return DevelopmentAssessmentResource::collection($avaliacoes);
    }

    public function store(StoreDevelopmentAssessmentRequest $request): JsonResponse
    {
        $avaliacao = $this->saveDevelopmentAssessment->execute($request->validated(), null, $this->currentUser($request));

        return (new DevelopmentAssessmentResource($avaliacao->loadMissing(self::RELACOES)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, DevelopmentAssessment $developmentAssessment): DevelopmentAssessmentResource
    {
        $avaliacao = DevelopmentAssessment::query()
            ->visibleTo($this->currentUser($request))
            ->with(self::RELACOES)
            ->whereKey($developmentAssessment->getKey())
            ->firstOrFail();

        $this->authorize('view', $avaliacao);

        return new DevelopmentAssessmentResource($avaliacao);
    }

    public function update(UpdateDevelopmentAssessmentRequest $request, DevelopmentAssessment $developmentAssessment): DevelopmentAssessmentResource
    {
        $avaliacao = $this->saveDevelopmentAssessment->execute($request->validated(), $developmentAssessment, $this->currentUser($request));

        return new DevelopmentAssessmentResource($avaliacao->loadMissing(self::RELACOES));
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
