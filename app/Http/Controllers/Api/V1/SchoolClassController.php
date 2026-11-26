<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Organization\AssignCaregiverToClass;
use App\Actions\Organization\CreateSchoolClass;
use App\Actions\Organization\DeleteSchoolClass;
use App\Actions\Organization\RemoveCaregiverFromClass;
use App\Actions\Organization\UpdateSchoolClass;
use App\Enums\EnrollmentStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\SchoolClass\AssignCaregiverRequest;
use App\Http\Requests\SchoolClass\StoreSchoolClassRequest;
use App\Http\Requests\SchoolClass\UpdateSchoolClassRequest;
use App\Http\Resources\SchoolClassResource;
use App\Models\Caregiver;
use App\Models\Enrollment;
use App\Models\InstitutionSetting;
use App\Models\SchoolClass;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class SchoolClassController extends Controller
{
    public function __construct(
        private readonly CreateSchoolClass $createSchoolClass,
        private readonly UpdateSchoolClass $updateSchoolClass,
        private readonly DeleteSchoolClass $deleteSchoolClass,
        private readonly AssignCaregiverToClass $assignCaregiverToClass,
        private readonly RemoveCaregiverFromClass $removeCaregiverFromClass
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', SchoolClass::class);

        $turmas = SchoolClass::query()
            ->visibleTo($this->currentUser($request))
            ->with(['academicYear', 'gradeLevel'])
            ->orderBy('nome')
            ->get();

        return SchoolClassResource::collection($turmas);
    }

    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        $turma = $this->createSchoolClass->execute($request->validated(), $this->currentUser($request));

        return (new SchoolClassResource($turma))->response()->setStatusCode(201);
    }

    public function show(Request $request, SchoolClass $schoolClass): SchoolClassResource
    {
        $turma = $this->findVisible($request, $schoolClass);
        $this->authorize('view', $turma);

        return new SchoolClassResource($turma);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): SchoolClassResource
    {
        $turma = $this->updateSchoolClass->execute($schoolClass, $request->validated(), $this->currentUser($request));

        return new SchoolClassResource($turma);
    }

    public function destroy(Request $request, SchoolClass $schoolClass): JsonResponse
    {
        $this->authorize('delete', $schoolClass);
        $this->deleteSchoolClass->execute($schoolClass, $this->currentUser($request));

        return response()->json(['message' => 'Turma removida.']);
    }

    public function attachCaregiver(AssignCaregiverRequest $request, SchoolClass $schoolClass): JsonResponse
    {
        $atribuicao = $this->assignCaregiverToClass->execute($schoolClass, $request->validated(), $this->currentUser($request));

        return response()->json([
            'message' => 'Cuidadora atribuida a turma.',
            'data' => [
                'id' => $atribuicao->getKey(),
                'school_class_id' => $atribuicao->school_class_id,
                'caregiver_id' => $atribuicao->caregiver_id,
                'data_inicio' => $atribuicao->data_inicio->toDateString(),
            ],
        ], 201);
    }

    public function detachCaregiver(Request $request, SchoolClass $schoolClass, Caregiver $caregiver): JsonResponse
    {
        $this->authorize('removeCaregiver', $schoolClass);
        $this->removeCaregiverFromClass->execute($schoolClass, $caregiver, $this->currentUser($request));

        return response()->json(['message' => 'Cuidadora removida da turma.']);
    }

    public function listPdf(Request $request, SchoolClass $schoolClass): Response
    {
        $turma = $this->findVisible($request, $schoolClass);
        $this->authorize('downloadList', $turma);

        $turma->loadMissing(['academicYear', 'gradeLevel']);
        $matriculas = Enrollment::query()
            ->where('school_class_id', $turma->getKey())
            ->where('estado', EnrollmentStatus::Activa->value)
            ->with('student')
            ->orderBy('numero_matricula')
            ->get();

        return Pdf::loadView('pdf.class-list', [
            'schoolClass' => $turma,
            'enrollments' => $matriculas,
            'institution' => InstitutionSetting::query()->first(),
        ])->setPaper('a4', 'portrait')->download('lista-turma-'.$turma->getKey().'.pdf');
    }

    private function findVisible(Request $request, SchoolClass $schoolClass): SchoolClass
    {
        return SchoolClass::query()
            ->visibleTo($this->currentUser($request))
            ->with(['academicYear', 'gradeLevel'])
            ->whereKey($schoolClass->getKey())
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
