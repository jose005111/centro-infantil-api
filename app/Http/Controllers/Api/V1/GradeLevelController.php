<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Organization\CreateGradeLevel;
use App\Actions\Organization\DeleteGradeLevel;
use App\Actions\Organization\UpdateGradeLevel;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\StoreGradeLevelRequest;
use App\Http\Requests\Organization\UpdateGradeLevelRequest;
use App\Http\Resources\GradeLevelResource;
use App\Models\GradeLevel;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GradeLevelController extends Controller
{
    public function __construct(
        private readonly CreateGradeLevel $createGradeLevel,
        private readonly UpdateGradeLevel $updateGradeLevel,
        private readonly DeleteGradeLevel $deleteGradeLevel
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', GradeLevel::class);

        return GradeLevelResource::collection(GradeLevel::query()->orderBy('ordem')->get());
    }

    public function store(StoreGradeLevelRequest $request): JsonResponse
    {
        $classe = $this->createGradeLevel->execute($request->validated(), $this->currentUser($request));

        return (new GradeLevelResource($classe))->response()->setStatusCode(201);
    }

    public function show(Request $request, GradeLevel $gradeLevel): GradeLevelResource
    {
        $this->authorize('view', $gradeLevel);

        return new GradeLevelResource($gradeLevel);
    }

    public function update(UpdateGradeLevelRequest $request, GradeLevel $gradeLevel): GradeLevelResource
    {
        $classe = $this->updateGradeLevel->execute($gradeLevel, $request->validated(), $this->currentUser($request));

        return new GradeLevelResource($classe);
    }

    public function destroy(Request $request, GradeLevel $gradeLevel): JsonResponse
    {
        $this->authorize('delete', $gradeLevel);
        $this->deleteGradeLevel->execute($gradeLevel, $this->currentUser($request));

        return response()->json(['message' => 'Classe removida.']);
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
