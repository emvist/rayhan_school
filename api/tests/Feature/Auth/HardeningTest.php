<?php

use App\Models\User;
use App\Services\LoginThrottle;
use Illuminate\Support\Facades\DB;

// Gaps left after the T2.3/T2.4 tests (T2.5).

function webHeaders(): array
{
    return ['Referer' => 'http://localhost:5173/login', 'Origin' => 'http://localhost:5173'];
}

it('refuses a web log-in without the CSRF token', function () {
    // Laravel skips CSRF checks while running tests; leave the "testing" environment for this one.
    app()->detectEnvironment(fn () => 'local');
    User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);

    $this->withHeaders(webHeaders())
        ->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass'])
        ->assertStatus(419)
        ->assertExactJson(['error' => ['code' => 'csrf_mismatch', 'message' => 'The page expired. Reload and try again.']]);

    $this->assertGuest('web');
});

it('accepts a web log-in with the CSRF token', function () {
    app()->detectEnvironment(fn () => 'local');
    User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);

    $this->withSession(['_token' => 'csrf-test-token'])
        ->withHeaders(webHeaders() + ['X-CSRF-TOKEN' => 'csrf-test-token'])
        ->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass'])
        ->assertOk();
});

it('gives a new session id at log-in (no session fixation)', function () {
    User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);
    $this->withSession(['probe' => 1]);
    $before = session()->getId();

    $this->withHeaders(webHeaders())
        ->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass'])
        ->assertOk();

    expect(session()->getId())->not->toBe($before);
});

it('signs out a disabled account that uses a session', function () {
    $user = User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);
    $this->withHeaders(webHeaders())
        ->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass'])
        ->assertOk();

    DB::table('users')->where('id', $user->id)->update(['is_active' => false]);
    app('auth')->guard('web')->setUser($user->fresh());

    $this->withHeaders(webHeaders())->getJson('/api/v1/auth/me')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthenticated');

    $this->assertGuest('web');
});

it('does not count locked tries, and says when to come back', function () {
    User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);
    $try = fn () => $this->withHeaders(webHeaders())
        ->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'bad']);

    foreach (range(1, LoginThrottle::MAX_PER_USERNAME_AND_IP) as $i) {
        $try()->assertStatus(401);
    }

    foreach (range(1, 3) as $i) {
        $retry = (int) $try()->assertStatus(429)->headers->get('Retry-After');
        expect($retry)->toBeGreaterThan(0)->toBeLessThanOrEqual(LoginThrottle::WINDOW_MINUTES * 60);
    }

    expect(DB::table('login_attempts')->count())->toBe(LoginThrottle::MAX_PER_USERNAME_AND_IP);
});

it('never shows the password or remember token', function () {
    $user = User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);
    $token = $this->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass', 'device_name' => 'x'])
        ->assertOk()
        ->json('token');

    $body = $this->withToken($token)->getJson('/api/v1/auth/me')->assertOk();

    expect(array_keys($body->json()))->toBe([
        'id', 'username', 'name', 'phone', 'email', 'role', 'portal',
        'permissions', 'must_change_password', 'last_login_at',
    ])
        ->and($body->getContent())->not->toContain($user->fresh()->password);
});

it('accepts a token only as a bearer header, and refuses a bad one', function () {
    $this->withToken('1|not-a-real-token')->getJson('/api/v1/auth/me')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthenticated');
});
