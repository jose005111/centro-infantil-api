<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Communication\AttachAnnouncementClasses;
use App\Actions\Communication\DeleteAnnouncement;
use App\Actions\Communication\DetachAnnouncementClass;
use App\Actions\Communication\SaveAnnouncement;
use App\Http\Controllers\Controller;
use App\Http\Requests\Communication\AttachSchoolClassesRequest;
use App\Http\Requests\Communication\StoreAnnouncementRequest;
use App\Http\Requests\Communication\UpdateAnnouncementRequest;
use App\Http\Resources\AnnouncementResource;
use App\Models\Announcement;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class AnnouncementController extends Controller
{
    private const RELACOES = ['createdBy', 'schoolClasses'];

    public function __construct(
        private readonly SaveAnnouncement $saveAnnouncement,
        private readonly DeleteAnnouncement $deleteAnnouncement,
        private readonly AttachAnnouncementClasses $attachAnnouncementClasses,
        private readonly DetachAnnouncementClass $detachAnnouncementClass
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Announcement::class);

        $avisos = QueryBuilder::for(Announcement::query()->visibleTo($this->currentUser($request)))
            ->allowedFilters(
                AllowedFilter::exact('titulo'),
                AllowedFilter::exact('para_todos'),
                AllowedFilter::exact('publicado_em')
            )
            ->allowedSorts('id', 'titulo', 'publicado_em', 'expira_em', 'created_at')
            ->defaultSort('-created_at')
            ->with(self::RELACOES)
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return AnnouncementResource::collection($avisos);
    }

    public function store(StoreAnnouncementRequest $request): JsonResponse
    {
        $aviso = $this->saveAnnouncement->execute($request->validated(), null, $this->currentUser($request));

        return (new AnnouncementResource($aviso->loadMissing(self::RELACOES)))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Announcement $announcement): AnnouncementResource
    {
        $aviso = $this->findVisible($request, $announcement);
        $this->authorize('view', $aviso);

        return new AnnouncementResource($aviso);
    }

    public function update(UpdateAnnouncementRequest $request, Announcement $announcement): AnnouncementResource
    {
        $aviso = $this->saveAnnouncement->execute($request->validated(), $announcement, $this->currentUser($request));

        return new AnnouncementResource($aviso->loadMissing(self::RELACOES));
    }

    public function destroy(Request $request, Announcement $announcement): JsonResponse
    {
        $this->authorize('delete', $announcement);
        $this->deleteAnnouncement->execute($announcement, $this->currentUser($request));

        return response()->json(['message' => 'Aviso removido.']);
    }

    public function attachClasses(AttachSchoolClassesRequest $request, Announcement $announcement): JsonResponse
    {
        $aviso = $this->findVisible($request, $announcement);
        $this->authorize('attachClasses', $aviso);

        $ids = (array) $request->validated('school_class_ids');
        $aviso = $this->attachAnnouncementClasses->execute($aviso, $ids, $this->currentUser($request));

        return (new AnnouncementResource($aviso->loadMissing(self::RELACOES)))
            ->response()
            ->setStatusCode(201);
    }

    public function detachClass(Request $request, Announcement $announcement, SchoolClass $schoolClass): JsonResponse
    {
        $aviso = $this->findVisible($request, $announcement);
        $this->authorize('detachClasses', $aviso);

        $this->detachAnnouncementClass->execute($aviso, $schoolClass, $this->currentUser($request));

        return response()->json(['message' => 'Turma removida do aviso.']);
    }

    private function findVisible(Request $request, Announcement $announcement): Announcement
    {
        return Announcement::query()
            ->visibleTo($this->currentUser($request))
            ->with(self::RELACOES)
            ->whereKey($announcement->getKey())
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
