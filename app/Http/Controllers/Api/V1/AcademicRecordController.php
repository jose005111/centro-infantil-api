<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\AcademicRecords\SaveAcademicRecord;
use App\Http\Controllers\Controller;
use App\Http\Requests\AcademicRecord\StoreAcademicRecordRequest;
use App\Http\Requests\AcademicRecord\UpdateAcademicRecordRequest;
use App\Http\Resources\AcademicRecordResource;
use App\Models\AcademicRecord;
use App\Models\Enrollment;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AcademicRecordController extends Controller
{
    public function __construct(private readonly SaveAcademicRecord $saveAcademicRecord) {}

    public function show(Request $request, Enrollment $enrollment): AcademicRecordResource
    {
        $this->authorize('viewAny', AcademicRecord::class);

        $registo = AcademicRecord::query()
            ->visibleTo($this->currentUser($request))
            ->where('enrollment_id', $enrollment->getKey())
            ->with(['enrollment', 'updatedBy'])
            ->firstOrFail();

        $this->authorize('view', $registo);

        return new AcademicRecordResource($registo);
    }

    public function store(StoreAcademicRecordRequest $request, Enrollment $enrollment): JsonResponse
    {
        $matricula = $this->findVisible($request, $enrollment);
        $registo = $this->saveAcademicRecord->execute($matricula, $request->validated(), $this->currentUser($request));

        return (new AcademicRecordResource($registo->loadMissing(['enrollment', 'updatedBy'])))
            ->response()
            ->setStatusCode(201);
    }

    public function update(UpdateAcademicRecordRequest $request, Enrollment $enrollment): AcademicRecordResource
    {
        $matricula = $this->findVisible($request, $enrollment);
        $registo = $this->saveAcademicRecord->execute($matricula, $request->validated(), $this->currentUser($request));

        return new AcademicRecordResource($registo->loadMissing(['enrollment', 'updatedBy']));
    }

    private function findVisible(Request $request, Enrollment $enrollment): Enrollment
    {
        return Enrollment::query()
            ->visibleTo($this->currentUser($request))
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
