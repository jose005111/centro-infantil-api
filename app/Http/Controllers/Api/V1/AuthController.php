<?php

namespace App\Http\Controllers\Api\V1;

use App\Actions\Auth\AuthenticateUser;
use App\Actions\Auth\ChangePassword;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\ChangePasswordRequest;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    public function login(LoginRequest $request, AuthenticateUser $authenticateUser): JsonResponse
    {
        $result = $authenticateUser->execute(
            (string) $request->validated('nome_utilizador'),
            (string) $request->validated('password')
        );

        return response()->json([
            'token_type' => $result['token_type'],
            'token' => $result['token'],
            'expires_in' => $result['expires_in'],
            'user' => new UserResource($result['user']),
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $user = $this->currentUser($request);
        $user->currentAccessToken()->delete();

        return response()->json(['message' => 'Sessao terminada.']);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($this->currentUser($request));
    }

    public function changePassword(ChangePasswordRequest $request, ChangePassword $changePassword): JsonResponse
    {
        $user = $this->currentUser($request);

        $changePassword->execute(
            $user,
            (string) $request->validated('password_atual'),
            (string) $request->validated('password_nova')
        );

        return response()->json(['message' => 'Palavra-passe alterada.']);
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
