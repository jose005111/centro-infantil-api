<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\DailyRecords\SaveDailyRecord;
use App\Http\Controllers\Controller;
use App\Http\Requests\DailyRecord\StoreDailyRecordRequest;
use App\Http\Requests\DailyRecord\UpdateDailyRecordRequest;
use App\Http\Resources\DailyRecordResource;
use App\Models\DailyRecord;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class DailyRecordController extends Controller
{
    private const RELACOES = ['enrollment', 'recordedBy'];

    public function __construct(private readonly SaveDailyRecord $saveDailyRecord) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', DailyRecord::class);

        $registos = QueryBuilder::for(DailyRecord::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('enrollment_id'),
                AllowedFilter::exact('data'),
                AllowedFilter::exact('presenca')
            )
            ->allowedSorts('id', 'data', 'created_at')
            ->defaultSort('-created_at')
            ->with(self::RELACOES)
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return DailyRecordResource::collection($registos);
    }

    public function store(StoreDailyRecordRequest $request): JsonResponse
    {
        $registo = $this->saveDailyRecord->execute($request->validated(), null, $this->currentUser($request));

        return (new DailyRecordResource($registo->loadMissing(self::RELACOES)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, DailyRecord $dailyRecord): DailyRecordResource
    {
        $registo = DailyRecord::query()
            ->visibleTo($this->currentUser($request))
            ->with(self::RELACOES)
            ->whereKey($dailyRecord->getKey())
            ->firstOrFail();

        $this->authorize('view', $registo);

        return new DailyRecordResource($registo);
    }

    public function update(UpdateDailyRecordRequest $request, DailyRecord $dailyRecord): DailyRecordResource
    {
        $registo = $this->saveDailyRecord->execute($request->validated(), $dailyRecord, $this->currentUser($request));

        return new DailyRecordResource($registo->loadMissing(self::RELACOES));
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
