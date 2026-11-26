<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Organization\CreateAcademicYear;
use App\Actions\Organization\DeleteAcademicYear;
use App\Actions\Organization\UpdateAcademicYear;
use App\Http\Controllers\Controller;
use App\Http\Requests\Organization\StoreAcademicYearRequest;
use App\Http\Requests\Organization\UpdateAcademicYearRequest;
use App\Http\Resources\AcademicYearResource;
use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AcademicYearController extends Controller
{
    public function __construct(
        private readonly CreateAcademicYear $createAcademicYear,
        private readonly UpdateAcademicYear $updateAcademicYear,
        private readonly DeleteAcademicYear $deleteAcademicYear
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', AcademicYear::class);

        $anos = AcademicYear::query()->orderByDesc('data_inicio')->get();

        return AcademicYearResource::collection($anos);
    }

    public function store(StoreAcademicYearRequest $request): JsonResponse
    {
        $ano = $this->createAcademicYear->execute($request->validated(), $this->currentUser($request));

        return (new AcademicYearResource($ano))->response()->setStatusCode(201);
    }

    public function show(Request $request, AcademicYear $academicYear): AcademicYearResource
    {
        $this->authorize('view', $academicYear);

        return new AcademicYearResource($academicYear);
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): AcademicYearResource
    {
        $ano = $this->updateAcademicYear->execute($academicYear, $request->validated(), $this->currentUser($request));

        return new AcademicYearResource($ano);
    }

    public function destroy(Request $request, AcademicYear $academicYear): JsonResponse
    {
        $this->authorize('delete', $academicYear);
        $this->deleteAcademicYear->execute($academicYear, $this->currentUser($request));

        return response()->json(['message' => 'Ano lectivo removido.']);
    }

    public function activate(Request $request, AcademicYear $academicYear): AcademicYearResource
    {
        $this->authorize('activate', $academicYear);

        $ano = $this->updateAcademicYear->execute($academicYear, ['activo' => true], $this->currentUser($request));

        return new AcademicYearResource($ano);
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
