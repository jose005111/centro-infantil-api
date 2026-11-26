<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Users\CreateUser;
use App\Actions\Users\DeactivateUser;
use App\Actions\Users\ResetUserPassword;
use App\Actions\Users\UpdateUser;
use App\Http\Controllers\Controller;
use App\Http\Requests\User\ResetUserPasswordRequest;
use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Spatie\QueryBuilder\AllowedFilter;
use Spatie\QueryBuilder\QueryBuilder;

class UserController extends Controller
{
    public function __construct(
        private readonly CreateUser $createUser,
        private readonly UpdateUser $updateUser,
        private readonly DeactivateUser $deactivateUser,
        private readonly ResetUserPassword $resetUserPassword,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $this->authorize('viewAny', User::class);

        $users = QueryBuilder::for(User::query())
            ->allowedFilters(...[
                AllowedFilter::partial('nome'),
                AllowedFilter::partial('nome_utilizador'),
                AllowedFilter::exact('perfil'),
                AllowedFilter::exact('activo'),
            ])
            ->allowedSorts(...['id', 'nome', 'nome_utilizador', 'created_at'])
            ->defaultSort('-created_at')
            ->paginate(min(50, max(1, $request->integer('per_page', 15))))
            ->appends($request->query());

        return UserResource::collection($users);
    }

    public function store(StoreUserRequest $request): JsonResponse
    {
        $this->authorize('create', User::class);

        $user = $this->createUser->execute($request->validated(), $this->currentUser($request));

        return (new UserResource($user))->response()->setStatusCode(201);
    }

    public function show(Request $request, User $user): UserResource
    {
        $this->authorize('view', $user);

        return new UserResource($user);
    }

    public function update(UpdateUserRequest $request, User $user): UserResource
    {
        $this->authorize('update', $user);

        $updated = $this->updateUser->execute($user, $request->validated(), $this->currentUser($request));

        return new UserResource($updated);
    }

    public function destroy(Request $request, User $user): JsonResponse
    {
        $this->authorize('delete', $user);

        $this->deactivateUser->execute($user, $this->currentUser($request));

        return response()->json(['message' => 'Utilizador desactivado.']);
    }

    public function resetPassword(ResetUserPasswordRequest $request, User $user): JsonResponse
    {
        $this->authorize('resetPassword', $user);

        $result = $this->resetUserPassword->execute($user, $this->currentUser($request));

        return response()->json([
            'password_temporaria' => $result['password_temporaria'],
        ]);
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
