<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Finance\DeleteLateFeeRule;
use App\Actions\Finance\SaveLateFeeRule;
use App\Http\Controllers\Controller;
use App\Http\Requests\LateFeeRule\StoreLateFeeRuleRequest;
use App\Http\Requests\LateFeeRule\UpdateLateFeeRuleRequest;
use App\Http\Resources\LateFeeRuleResource;
use App\Models\LateFeeRule;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class LateFeeRuleController extends Controller
{
    public function __construct(
        private readonly SaveLateFeeRule $saveLateFeeRule,
        private readonly DeleteLateFeeRule $deleteLateFeeRule
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', LateFeeRule::class);

        $rules = QueryBuilder::for(LateFeeRule::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('academic_year_id'),
                AllowedFilter::exact('grade_level_id'),
                AllowedFilter::exact('tipo'),
                AllowedFilter::exact('activo')
            )
            ->allowedSorts('id', 'valor', 'dias_tolerancia', 'created_at')
            ->defaultSort('-created_at')
            ->with(['academicYear', 'gradeLevel'])
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return LateFeeRuleResource::collection($rules);
    }

    public function store(StoreLateFeeRuleRequest $request): JsonResponse
    {
        $this->authorize('create', LateFeeRule::class);

        $rule = $this->saveLateFeeRule->execute($request->validated(), $this->currentUser($request));

        return (new LateFeeRuleResource($rule->loadMissing(['academicYear', 'gradeLevel'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, LateFeeRule $lateFeeRule): LateFeeRuleResource
    {
        $lateFeeRule = LateFeeRule::query()
            ->visibleTo($this->currentUser($request))
            ->with(['academicYear', 'gradeLevel'])
            ->whereKey($lateFeeRule->getKey())
            ->firstOrFail();

        $this->authorize('view', $lateFeeRule);

        return new LateFeeRuleResource($lateFeeRule);
    }

    public function update(UpdateLateFeeRuleRequest $request, LateFeeRule $lateFeeRule): LateFeeRuleResource
    {
        $this->authorize('update', $lateFeeRule);

        $updated = $this->saveLateFeeRule->execute($request->validated(), $this->currentUser($request), $lateFeeRule);

        return new LateFeeRuleResource($updated->loadMissing(['academicYear', 'gradeLevel']));
    }

    public function destroy(Request $request, LateFeeRule $lateFeeRule): JsonResponse
    {
        $this->authorize('delete', $lateFeeRule);

        $this->deleteLateFeeRule->execute($lateFeeRule, $this->currentUser($request));

        return response()->json(['message' => 'Regra de multa removida.']);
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
