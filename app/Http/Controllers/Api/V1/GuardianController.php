<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\People\CreateGuardian;
use App\Actions\People\DeleteGuardian;
use App\Actions\People\UpdateGuardian;
use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreGuardianRequest;
use App\Http\Requests\People\UpdateGuardianRequest;
use App\Http\Resources\GuardianResource;
use App\Models\Guardian;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class GuardianController extends Controller
{
    public function __construct(
        private readonly CreateGuardian $createGuardian,
        private readonly UpdateGuardian $updateGuardian,
        private readonly DeleteGuardian $deleteGuardian
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Guardian::class);

        return GuardianResource::collection(Guardian::query()->orderBy('nome_completo')->get());
    }

    public function store(StoreGuardianRequest $request): JsonResponse
    {
        $resultado = $this->createGuardian->execute($request->validated(), $this->currentUser($request));

        return $this->resourceResponse($resultado, 201);
    }

    public function show(Request $request, Guardian $guardian): GuardianResource
    {
        $this->authorize('view', $guardian);

        return new GuardianResource($guardian);
    }

    public function update(UpdateGuardianRequest $request, Guardian $guardian): JsonResponse
    {
        $resultado = $this->updateGuardian->execute($guardian, $request->validated(), $this->currentUser($request));

        return $this->resourceResponse($resultado, 200);
    }

    public function destroy(Request $request, Guardian $guardian): JsonResponse
    {
        $this->authorize('delete', $guardian);
        $this->deleteGuardian->execute($guardian, $this->currentUser($request));

        return response()->json(['message' => 'Encarregado removido.']);
    }

    private function resourceResponse(array $resultado, int $status): JsonResponse
    {
        $dados = ['data' => new GuardianResource($resultado['guardian'])];

        if ($resultado['password_temporaria'] !== null) {
            $dados['password_temporaria'] = $resultado['password_temporaria'];
        }

        return response()->json($dados, $status);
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
