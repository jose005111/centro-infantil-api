<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsurePasswordIsChanged
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User || ! $user->deve_alterar_password) {
            return $next($request);
        }

        if ($request->routeIs('auth.password.change', 'auth.logout', 'auth.me')) {
            return $next($request);
        }

        return response()->json([
            'message' => 'Tem de alterar a palavra-passe temporaria.',
        ], 403);
    }
}
