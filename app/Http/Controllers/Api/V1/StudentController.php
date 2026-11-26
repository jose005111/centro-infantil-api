<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\People\CreateStudent;
use App\Actions\People\DeactivateStudent;
use App\Actions\People\UpdateStudent;
use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreStudentRequest;
use App\Http\Requests\People\UpdateStudentRequest;
use App\Http\Resources\StudentResource;
use App\Models\Student;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class StudentController extends Controller
{
    public function __construct(
        private readonly CreateStudent $createStudent,
        private readonly UpdateStudent $updateStudent,
        private readonly DeactivateStudent $deactivateStudent
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Student::class);

        $alunos = Student::query()
            ->visibleTo($this->currentUser($request))
            ->orderBy('nome_completo')
            ->get();

        return StudentResource::collection($alunos);
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $aluno = $this->createStudent->execute($request->validated(), $this->currentUser($request));

        return (new StudentResource($aluno))->response()->setStatusCode(201);
    }

    public function show(Request $request, Student $student): StudentResource
    {
        $aluno = $this->findVisible($request, $student);
        $this->authorize('view', $aluno);

        return new StudentResource($aluno);
    }

    public function update(UpdateStudentRequest $request, Student $student): StudentResource
    {
        $aluno = $this->updateStudent->execute($student, $request->validated(), $this->currentUser($request));

        return new StudentResource($aluno);
    }

    public function destroy(Request $request, Student $student): JsonResponse
    {
        $this->authorize('delete', $student);
        $this->deactivateStudent->execute($student, $this->currentUser($request));

        return response()->json(['message' => 'Aluno desactivado.']);
    }

    private function findVisible(Request $request, Student $student): Student
    {
        return Student::query()
            ->visibleTo($this->currentUser($request))
            ->whereKey($student->getKey())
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
