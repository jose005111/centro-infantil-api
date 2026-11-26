<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\People\CreateGuardianStudent;
use App\Actions\People\DeleteGuardianStudent;
use App\Actions\People\UpdateGuardianStudent;
use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreGuardianStudentRequest;
use App\Http\Requests\People\UpdateGuardianStudentRequest;
use App\Http\Resources\GuardianStudentResource;
use App\Models\GuardianStudent;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GuardianStudentController extends Controller
{
    public function __construct(
        private readonly CreateGuardianStudent $createGuardianStudent,
        private readonly UpdateGuardianStudent $updateGuardianStudent,
        private readonly DeleteGuardianStudent $deleteGuardianStudent
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', GuardianStudent::class);

        return GuardianStudentResource::collection(GuardianStudent::query()->orderBy('student_id')->get());
    }

    public function store(StoreGuardianStudentRequest $request): JsonResponse
    {
        $ligacao = $this->createGuardianStudent->execute($request->validated(), $this->currentUser($request));

        return (new GuardianStudentResource($ligacao))->response()->setStatusCode(201);
    }

    public function show(Request $request, GuardianStudent $guardianStudent): GuardianStudentResource
    {
        $this->authorize('view', $guardianStudent);

        return new GuardianStudentResource($guardianStudent);
    }

    public function update(UpdateGuardianStudentRequest $request, GuardianStudent $guardianStudent): GuardianStudentResource
    {
        $ligacao = $this->updateGuardianStudent->execute($guardianStudent, $request->validated(), $this->currentUser($request));

        return new GuardianStudentResource($ligacao);
    }

    public function destroy(Request $request, GuardianStudent $guardianStudent): JsonResponse
    {
        $this->authorize('delete', $guardianStudent);
        $this->deleteGuardianStudent->execute($guardianStudent, $this->currentUser($request));

        return response()->json(['message' => 'Ligacao removida.']);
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
