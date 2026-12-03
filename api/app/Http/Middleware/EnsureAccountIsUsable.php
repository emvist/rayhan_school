<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs after auth:sanctum on every signed-in route.
 * - A disabled account (or a role with no portal) is signed out at once: 401.
 * - While must_change_password is set, only /auth/me, /auth/logout and /auth/password work: 403.
 */
class EnsureAccountIsUsable
{
    public const PASSWORD_ROUTES = ['auth.me', 'auth.logout', 'auth.password'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user->canLogIn()) {
            $token = $user->currentAccessToken();
            if ($token instanceof PersonalAccessToken) {
                $token->delete();
            } elseif ($request->hasSession()) {
                auth()->guard('web')->logout();
                $request->session()->invalidate();
            }

            throw new AuthenticationException;
        }

        if ($user->must_change_password && ! $request->routeIs(...self::PASSWORD_ROUTES)) {
            return response()->json(['error' => [
                'code' => 'password_change_required',
                'message' => 'Change your password to continue.',
            ]], 403);
        }

        return $next($request);
    }
}
