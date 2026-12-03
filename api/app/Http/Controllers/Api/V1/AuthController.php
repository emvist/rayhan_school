<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\LoginThrottle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\PersonalAccessToken;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

class AuthController extends Controller
{
    /**
     * Precomputed Argon2id hash (same cost as config hashing.argon: m=65536, t=4, p=1) of a throwaway string.
     * A missing username is checked against it, so it costs one hash, the same as a wrong password.
     * Not built at runtime: PHP state does not survive between requests, so that would cost two hashes.
     */
    private const DUMMY_HASH = '$argon2id$v=19$m=65536,t=4,p=1$TExVMkFoTWhORGpUdnYudA$z1Q+LPvy8XilTQxwyJxUAoWhb/PsMAlxOYxjoCWTFu4';

    /**
     * Web: call GET /sanctum/csrf-cookie first, then log in; a session cookie is set.
     * App: send device_name; a bearer token is returned.
     * The optional `role` (the log-in tab) is accepted and ignored: the portal comes from the account.
     */
    public function login(Request $request, LoginThrottle $throttle, AuditLogger $audit): JsonResponse
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:255'],
            'role' => ['nullable', 'string', 'max:30'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ]);

        if (! $request->hasSession() && empty($data['device_name'])) {
            throw ValidationException::withMessages(['device_name' => 'A device name is required for token log-in.']);
        }

        $ip = (string) $request->ip();

        if ($wait = $throttle->lockedFor($data['username'], $ip)) {
            throw new TooManyRequestsHttpException($wait);
        }

        $user = User::with('role')->where('username', $data['username'])->first();

        // One answer for an unknown username, a wrong password, an inactive account and a guardian,
        // so the reply never shows whether an account exists or what it is.
        // An unknown username still pays for one hash check, so timing does not show which usernames exist.
        $passwordOk = Hash::check($data['password'], $user?->password ?? self::DUMMY_HASH);

        if (! $user || ! $passwordOk || ! $user->canLogIn()) {
            $throttle->record($data['username'], $ip, false);
            // Internal only: the reason is never sent to the caller.
            $audit->log('auth.login_failed', $user, [
                'username' => $data['username'],
                'reason' => match (true) {
                    ! $user => 'unknown_user',
                    ! $passwordOk => 'wrong_password',
                    ! $user->is_active => 'inactive',
                    default => 'no_portal',
                },
            ]);

            return response()->json(['error' => [
                'code' => 'invalid_credentials',
                'message' => 'Wrong username or password.',
            ]], 401);
        }

        $throttle->record($data['username'], $ip, true);
        $user->forceFill(['last_login_at' => now()])->save();
        $audit->log('auth.login', $user, ['method' => empty($data['device_name']) ? 'session' : 'token'], $user->id);

        if (! empty($data['device_name'])) {
            $token = $user->createToken($data['device_name'])->plainTextToken;

            return response()->json(['user' => new UserResource($user), 'token' => $token]);
        }

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        return response()->json(['user' => new UserResource($user)]);
    }

    public function me(Request $request): UserResource
    {
        return new UserResource($request->user()->load('role'));
    }

    public function logout(Request $request, AuditLogger $audit): JsonResponse
    {
        $audit->log('auth.logout', $request->user());

        $token = $request->user()->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        } else {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['status' => 'ok']);
    }

    public function changePassword(Request $request, AuditLogger $audit): JsonResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'current_password' => ['required', 'string', 'current_password:sanctum'],
            'password' => ['required', 'string', 'confirmed', 'different:current_password', Password::min(8)],
        ]);

        $user->forceFill(['password' => $data['password'], 'must_change_password' => false])->save();
        $audit->log('auth.password_change', $user);

        // Sign out every other device; keep the one that made this request.
        $current = $user->currentAccessToken();
        $user->tokens()
            ->when($current instanceof PersonalAccessToken, fn ($q) => $q->whereKeyNot($current->getKey()))
            ->delete();

        if ($request->hasSession()) {
            $request->session()->regenerate();
        }

        return response()->json(['status' => 'ok']);
    }
}
