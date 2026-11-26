<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\People\CreateCaregiver;
use App\Actions\People\DeactivateCaregiver;
use App\Actions\People\UpdateCaregiver;
use App\Http\Controllers\Controller;
use App\Http\Requests\People\StoreCaregiverRequest;
use App\Http\Requests\People\UpdateCaregiverRequest;
use App\Http\Resources\CaregiverResource;
use App\Models\Caregiver;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CaregiverController extends Controller
{
    public function __construct(
        private readonly CreateCaregiver $createCaregiver,
        private readonly UpdateCaregiver $updateCaregiver,
        private readonly DeactivateCaregiver $deactivateCaregiver
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', Caregiver::class);

        return CaregiverResource::collection(Caregiver::query()->orderBy('nome_completo')->get());
    }

    public function store(StoreCaregiverRequest $request): JsonResponse
    {
        $resultado = $this->createCaregiver->execute($request->validated(), $this->currentUser($request));

        return $this->resourceResponse($resultado, 201);
    }

    public function show(Request $request, Caregiver $caregiver): CaregiverResource
    {
        $this->authorize('view', $caregiver);

        return new CaregiverResource($caregiver);
    }

    public function update(UpdateCaregiverRequest $request, Caregiver $caregiver): JsonResponse
    {
        $resultado = $this->updateCaregiver->execute($caregiver, $request->validated(), $this->currentUser($request));

        return $this->resourceResponse($resultado, 200);
    }

    public function destroy(Request $request, Caregiver $caregiver): JsonResponse
    {
        $this->authorize('delete', $caregiver);
        $this->deactivateCaregiver->execute($caregiver, $this->currentUser($request));

        return response()->json(['message' => 'Cuidadora desactivada.']);
    }

    private function resourceResponse(array $resultado, int $status): JsonResponse
    {
        $dados = ['data' => new CaregiverResource($resultado['caregiver'])];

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
