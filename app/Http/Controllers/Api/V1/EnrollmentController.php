<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Enrollments\ActivateEnrollment;
use App\Actions\Enrollments\CancelEnrollment;
use App\Actions\Enrollments\ChangeEnrollmentClass;
use App\Actions\Enrollments\CreateEnrollment;
use App\Actions\Enrollments\UpdateEnrollment;
use App\Http\Controllers\Controller;
use App\Http\Requests\Enrollment\ChangeEnrollmentClassRequest;
use App\Http\Requests\Enrollment\StoreEnrollmentRequest;
use App\Http\Requests\Enrollment\UpdateEnrollmentRequest;
use App\Http\Resources\EnrollmentClassHistoryResource;
use App\Http\Resources\EnrollmentResource;
use App\Models\Enrollment;
use App\Models\GuardianStudent;
use App\Models\InstitutionSetting;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Symfony\Component\HttpFoundation\Response;

class EnrollmentController extends Controller
{
    public function __construct(
        private readonly CreateEnrollment $createEnrollment,
        private readonly UpdateEnrollment $updateEnrollment,
        private readonly CancelEnrollment $cancelEnrollment,
        private readonly ActivateEnrollment $activateEnrollment,
        private readonly ChangeEnrollmentClass $changeEnrollmentClass
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Enrollment::class);

        $matriculas = Enrollment::query()
            ->visibleTo($this->currentUser($request))
            ->with(['student', 'academicYear', 'schoolClass'])
            ->orderByDesc('created_at')
            ->get();

        return EnrollmentResource::collection($matriculas);
    }

    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        $matricula = $this->createEnrollment->execute($request->validated(), $this->currentUser($request));

        return (new EnrollmentResource($matricula->loadMissing(['student', 'academicYear', 'schoolClass'])))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Request $request, Enrollment $enrollment): EnrollmentResource
    {
        $matricula = $this->findVisible($request, $enrollment);
        $this->authorize('view', $matricula);

        return new EnrollmentResource($matricula);
    }

    public function update(UpdateEnrollmentRequest $request, Enrollment $enrollment): EnrollmentResource
    {
        $matricula = $this->updateEnrollment->execute($enrollment, $request->validated(), $this->currentUser($request));

        return new EnrollmentResource($matricula);
    }

    public function destroy(Request $request, Enrollment $enrollment): JsonResponse
    {
        $this->authorize('delete', $enrollment);
        $this->cancelEnrollment->execute($enrollment, $this->currentUser($request));

        return response()->json(['message' => 'Matricula cancelada.']);
    }

    public function activate(Request $request, Enrollment $enrollment): EnrollmentResource
    {
        $this->authorize('activate', $enrollment);

        $matricula = $this->activateEnrollment->execute($enrollment, $this->currentUser($request));

        return new EnrollmentResource($matricula->loadMissing(['student', 'academicYear', 'schoolClass']));
    }

    public function changeClass(ChangeEnrollmentClassRequest $request, Enrollment $enrollment): EnrollmentResource
    {
        $matricula = $this->changeEnrollmentClass->execute($enrollment, $request->validated(), $this->currentUser($request));

        return new EnrollmentResource($matricula->loadMissing(['student', 'academicYear', 'schoolClass']));
    }

    public function classHistory(Request $request, Enrollment $enrollment): AnonymousResourceCollection
    {
        $matricula = $this->findVisible($request, $enrollment);
        $this->authorize('viewHistory', $matricula);

        $historico = $matricula->classHistories()->with('schoolClass')->orderBy('data_inicio')->get();

        return EnrollmentClassHistoryResource::collection($historico);
    }

    public function formPdf(Request $request, Enrollment $enrollment): Response
    {
        $matricula = $this->findVisible($request, $enrollment);
        $this->authorize('downloadForm', $matricula);

        $matricula->loadMissing(['student', 'academicYear', 'schoolClass', 'classHistories.schoolClass']);
        $encarregados = GuardianStudent::query()
            ->where('student_id', $matricula->student_id)
            ->with('guardian')
            ->orderBy('parentesco')
            ->get();

        return Pdf::loadView('pdf.enrollment-form', [
            'enrollment' => $matricula,
            'guardians' => $encarregados,
            'history' => $matricula->classHistories,
            'institution' => InstitutionSetting::query()->first(),
        ])->setPaper('a4', 'portrait')->download('ficha-matricula-'.$matricula->numero_matricula.'.pdf');
    }

    private function findVisible(Request $request, Enrollment $enrollment): Enrollment
    {
        return Enrollment::query()
            ->visibleTo($this->currentUser($request))
            ->with(['student', 'academicYear', 'schoolClass'])
            ->whereKey($enrollment->getKey())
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
