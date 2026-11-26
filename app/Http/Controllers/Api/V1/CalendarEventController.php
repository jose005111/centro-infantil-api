<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Communication\AttachCalendarEventClasses;
use App\Actions\Communication\DeleteCalendarEvent;
use App\Actions\Communication\DetachCalendarEventClass;
use App\Actions\Communication\SaveCalendarEvent;
use App\Http\Controllers\Controller;
use App\Http\Requests\Communication\AttachSchoolClassesRequest;
use App\Http\Requests\Communication\StoreCalendarEventRequest;
use App\Http\Requests\Communication\UpdateCalendarEventRequest;
use App\Http\Resources\CalendarEventResource;
use App\Models\CalendarEvent;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class CalendarEventController extends Controller
{
    private const RELACOES = ['createdBy', 'schoolClasses'];

    public function __construct(
        private readonly SaveCalendarEvent $saveCalendarEvent,
        private readonly DeleteCalendarEvent $deleteCalendarEvent,
        private readonly AttachCalendarEventClasses $attachCalendarEventClasses,
        private readonly DetachCalendarEventClass $detachCalendarEventClass
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', CalendarEvent::class);

        $actividades = QueryBuilder::for(CalendarEvent::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('titulo'),
                AllowedFilter::exact('para_todos'),
                AllowedFilter::exact('publicado_em')
            )
            ->allowedSorts('id', 'titulo', 'inicio_em', 'fim_em', 'created_at')
            ->defaultSort('-created_at')
            ->with(self::RELACOES)
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return CalendarEventResource::collection($actividades);
    }

    public function store(StoreCalendarEventRequest $request): JsonResponse
    {
        $actividade = $this->saveCalendarEvent->execute($request->validated(), null, $this->currentUser($request));

        return (new CalendarEventResource($actividade->loadMissing(self::RELACOES)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, CalendarEvent $calendarEvent): CalendarEventResource
    {
        $actividade = $this->findVisible($request, $calendarEvent);
        $this->authorize('view', $actividade);

        return new CalendarEventResource($actividade);
    }

    public function update(UpdateCalendarEventRequest $request, CalendarEvent $calendarEvent): CalendarEventResource
    {
        $actividade = $this->saveCalendarEvent->execute($request->validated(), $calendarEvent, $this->currentUser($request));

        return new CalendarEventResource($actividade->loadMissing(self::RELACOES));
    }

    public function destroy(Request $request, CalendarEvent $calendarEvent): JsonResponse
    {
        $this->authorize('delete', $calendarEvent);
        $this->deleteCalendarEvent->execute($calendarEvent, $this->currentUser($request));

        return response()->json(['message' => 'Actividade removida.']);
    }

    public function attachClasses(AttachSchoolClassesRequest $request, CalendarEvent $calendarEvent): JsonResponse
    {
        $actividade = $this->findVisible($request, $calendarEvent);
        $this->authorize('attachClasses', $actividade);

        $ids = (array) $request->validated('school_class_ids');
        $actividade = $this->attachCalendarEventClasses->execute($actividade, $ids, $this->currentUser($request));

        return (new CalendarEventResource($actividade->loadMissing(self::RELACOES)))
            ->response()
            ->setStatusCode(201);
    }

    public function detachClass(Request $request, CalendarEvent $calendarEvent, SchoolClass $schoolClass): JsonResponse
    {
        $actividade = $this->findVisible($request, $calendarEvent);
        $this->authorize('detachClasses', $actividade);

        $this->detachCalendarEventClass->execute($actividade, $schoolClass, $this->currentUser($request));

        return response()->json(['message' => 'Turma removida da actividade.']);
    }

    private function findVisible(Request $request, CalendarEvent $calendarEvent): CalendarEvent
    {
        return CalendarEvent::query()
            ->visibleTo($this->currentUser($request))
            ->with(self::RELACOES)
            ->whereKey($calendarEvent->getKey())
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
