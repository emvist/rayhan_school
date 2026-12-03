<?php

use App\Http\Middleware\EnsureAccountIsUsable;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;

function appLogin(User $user, string $password = 'secret-pass', string $device = 'phone'): string
{
    return test()->postJson('/api/v1/auth/login', ['username' => $user->username, 'password' => $password, 'device_name' => $device])
        ->assertOk()
        ->json('token');
}

beforeEach(function () {
    // A stand-in for any later signed-in route (the real ones arrive in Phase 3 and 4).
    Route::middleware(['api', 'auth:sanctum', EnsureAccountIsUsable::class])
        ->get('/api/v1/_signed-in', fn () => ['ok' => true]);
});

it('blocks other routes until the first-login password change', function () {
    $user = User::factory()->mustChangePassword()->create(['password' => 'secret-pass']);
    $token = appLogin($user);

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('must_change_password', true);

    $this->withToken($token)->getJson('/api/v1/_signed-in')
        ->assertStatus(403)
        ->assertJsonPath('error.code', 'password_change_required');

    $this->withToken($token)->postJson('/api/v1/auth/password', [
        'current_password' => 'secret-pass',
        'password' => 'new-pass-123',
        'password_confirmation' => 'new-pass-123',
    ])->assertOk();

    $user->refresh();
    expect($user->must_change_password)->toBeFalse()
        ->and(Hash::check('new-pass-123', $user->password))->toBeTrue();

    $this->withToken($token)->getJson('/api/v1/_signed-in')->assertOk();
});

it('checks the current password and the new one', function (array $body, string $field) {
    $user = User::factory()->create(['password' => 'secret-pass']);
    $token = appLogin($user);

    $this->withToken($token)->postJson('/api/v1/auth/password', $body)
        ->assertStatus(422)
        ->assertJsonStructure(['error' => ['fields' => [$field]]]);
})->with([
    'wrong current password' => [['current_password' => 'nope', 'password' => 'new-pass-123', 'password_confirmation' => 'new-pass-123'], 'current_password'],
    'too short' => [['current_password' => 'secret-pass', 'password' => 'short', 'password_confirmation' => 'short'], 'password'],
    'not confirmed' => [['current_password' => 'secret-pass', 'password' => 'new-pass-123', 'password_confirmation' => 'other-123'], 'password'],
    'same as before' => [['current_password' => 'secret-pass', 'password' => 'secret-pass', 'password_confirmation' => 'secret-pass'], 'password'],
]);

it('signs out other devices after a password change', function () {
    $user = User::factory()->create(['password' => 'secret-pass']);
    $phone = appLogin($user, device: 'phone');
    $tablet = appLogin($user, device: 'tablet');

    $this->withToken($phone)->postJson('/api/v1/auth/password', [
        'current_password' => 'secret-pass',
        'password' => 'new-pass-123',
        'password_confirmation' => 'new-pass-123',
    ])->assertOk();
    app('auth')->forgetGuards();

    $this->withToken($tablet)->getJson('/api/v1/auth/me')->assertStatus(401);
    app('auth')->forgetGuards();
    $this->withToken($phone)->getJson('/api/v1/auth/me')->assertOk();
});

it('signs out a disabled account at once', function () {
    $user = User::factory()->create(['password' => 'secret-pass']);
    $token = appLogin($user);

    $user->update(['is_active' => false]);
    app('auth')->forgetGuards();

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthenticated');

    expect($user->tokens()->count())->toBe(0);
});
