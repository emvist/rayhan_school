<?php

use App\Models\User;
use App\Services\LoginThrottle;
use Illuminate\Support\Facades\DB;

// A request from the React app (a Sanctum stateful domain) gets a session.
function fromWeb(): array
{
    return ['Referer' => 'http://localhost:5173/login', 'Origin' => 'http://localhost:5173'];
}

function makeUser(string $role = 'teacher', array $attrs = []): User
{
    return User::factory()->role($role)->create(['username' => 'u_'.$role, 'password' => 'secret-pass'] + $attrs);
}

it('logs in from the web with a session cookie', function () {
    $user = makeUser('teacher');

    $this->withHeaders(fromWeb())
        ->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass', 'role' => 'admin'])
        ->assertOk()
        ->assertJsonPath('user.username', 'u_teacher')
        ->assertJsonPath('user.role', 'teacher')
        ->assertJsonPath('user.portal', 'admin')
        ->assertJsonMissingPath('token')
        ->assertJsonMissingPath('user.password');

    $this->assertAuthenticatedAs($user, 'web');
    expect($user->fresh()->last_login_at)->not->toBeNull();

    $this->withHeaders(fromWeb())->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('username', 'u_teacher')
        ->assertJsonPath('permissions', ['attendance.mark', 'attendance.view', 'exams.enter_marks', 'homework.manage', 'students.view']);
});

it('logs in from the app with a bearer token', function () {
    makeUser('student');

    $token = $this->postJson('/api/v1/auth/login', ['username' => 'u_student', 'password' => 'secret-pass', 'device_name' => 'Pixel 8'])
        ->assertOk()
        ->assertJsonPath('user.portal', 'student')
        ->json('token');

    expect($token)->toBeString()->not->toBeEmpty();

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('role', 'student')
        ->assertJsonPath('permissions', []);
});

it('needs a device name when the request has no session', function () {
    makeUser();

    $this->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass'])
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['fields' => ['device_name']]]);
});

it('picks the portal from the role, whatever tab was used', function (string $role, string $portal) {
    makeUser($role);

    $this->withHeaders(fromWeb())
        ->postJson('/api/v1/auth/login', ['username' => 'u_'.$role, 'password' => 'secret-pass', 'role' => 'student'])
        ->assertOk()
        ->assertJsonPath('user.portal', $portal);
})->with([
    ['student', 'student'],
    ['admin', 'admin'],
    ['teacher', 'admin'],
    ['accountant', 'admin'],
    ['superadmin', 'superadmin'],
]);

it('gives the super admin every permission code', function () {
    makeUser('superadmin');

    $this->postJson('/api/v1/auth/login', ['username' => 'u_superadmin', 'password' => 'secret-pass', 'device_name' => 't'])
        ->assertOk()
        ->assertJsonCount(DB::table('permissions')->count(), 'user.permissions');
});

it('gives one answer for every refused log-in', function (array $attrs, string $role, string $password) {
    makeUser($role, $attrs);

    $this->withHeaders(fromWeb())
        ->postJson('/api/v1/auth/login', ['username' => 'u_'.$role, 'password' => $password])
        ->assertStatus(401)
        ->assertExactJson(['error' => ['code' => 'invalid_credentials', 'message' => 'Wrong username or password.']]);

    $this->assertGuest('web');
})->with([
    'wrong password' => [[], 'teacher', 'wrong-pass'],
    'inactive account' => [['is_active' => false], 'teacher', 'secret-pass'],
    'guardian (no portal yet)' => [[], 'guardian', 'secret-pass'],
]);

it('gives the same answer for an unknown username', function () {
    $this->withHeaders(fromWeb())
        ->postJson('/api/v1/auth/login', ['username' => 'nobody', 'password' => 'x'])
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'invalid_credentials');
});

it('stores passwords with argon2id', function () {
    $user = makeUser();

    expect(DB::table('users')->where('id', $user->id)->value('password'))->toStartWith('$argon2id$');
});

it('records every attempt in login_attempts', function () {
    makeUser();

    $this->withHeaders(fromWeb())->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'bad']);
    $this->withHeaders(fromWeb())->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass']);

    expect(DB::table('login_attempts')->orderBy('id')->pluck('success')->map(fn ($s) => (bool) $s)->all())
        ->toBe([false, true]);
});

it('locks a username and IP after 5 failures for 15 minutes', function () {
    makeUser();
    $try = fn (string $password) => $this->withHeaders(fromWeb())
        ->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => $password]);

    foreach (range(1, 5) as $i) {
        $try('bad')->assertStatus(401);
    }

    // Locked: even the right password is refused, and the reply says when to retry.
    $try('secret-pass')
        ->assertStatus(429)
        ->assertJsonPath('error.code', 'too_many_requests')
        ->assertHeader('Retry-After');

    // Another IP is not locked for this username.
    $this->withHeaders(fromWeb())->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
        ->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass'])
        ->assertOk();

    $this->travel(LoginThrottle::WINDOW_MINUTES + 1)->minutes();

    $try('secret-pass')->assertOk();
});

it('clears earlier failures after a successful log-in', function () {
    makeUser();
    $try = fn (string $password) => $this->withHeaders(fromWeb())
        ->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => $password]);

    foreach (range(1, 4) as $i) {
        $try('bad');
    }
    $this->travel(1)->seconds();
    $try('secret-pass')->assertOk();
    $this->travel(1)->seconds();

    foreach (range(1, 4) as $i) {
        $try('bad')->assertStatus(401);
    }
});

it('locks an IP after 20 failures across usernames', function () {
    foreach (range(1, LoginThrottle::MAX_PER_IP) as $i) {
        $this->withHeaders(fromWeb())->postJson('/api/v1/auth/login', ['username' => "guess{$i}", 'password' => 'x'])
            ->assertStatus(401);
    }

    makeUser();
    $this->withHeaders(fromWeb())->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass'])
        ->assertStatus(429);
});

it('locks a username after 30 failures from many IPs', function () {
    makeUser();

    // 6 IPs x 5 failures: no single IP or pair passes its own limit.
    foreach (range(1, LoginThrottle::MAX_PER_USERNAME) as $i) {
        $this->withHeaders(fromWeb())->withServerVariables(['REMOTE_ADDR' => '10.0.1.'.intdiv($i - 1, 5)])
            ->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'bad'])
            ->assertStatus(401);
    }

    // A fresh IP with the right password is still refused.
    $this->withHeaders(fromWeb())->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
        ->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass'])
        ->assertStatus(429);

    // Other usernames are not affected.
    makeUser('accountant');
    $this->withHeaders(fromWeb())->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
        ->postJson('/api/v1/auth/login', ['username' => 'u_accountant', 'password' => 'secret-pass'])
        ->assertOk();

    $this->travel(LoginThrottle::WINDOW_MINUTES + 1)->minutes();

    $this->withHeaders(fromWeb())->withServerVariables(['REMOTE_ADDR' => '10.0.2.1'])
        ->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass'])
        ->assertOk();
});

it('logs out a web session', function () {
    makeUser();
    $this->withHeaders(fromWeb())->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass'])->assertOk();

    $this->withHeaders(fromWeb())->postJson('/api/v1/auth/logout')->assertOk();

    $this->assertGuest('web');
});

it('logs out an app token', function () {
    makeUser();
    $token = $this->postJson('/api/v1/auth/login', ['username' => 'u_teacher', 'password' => 'secret-pass', 'device_name' => 't'])->json('token');

    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();
    app('auth')->forgetGuards();

    $this->withToken($token)->getJson('/api/v1/auth/me')
        ->assertStatus(401)
        ->assertJsonPath('error.code', 'unauthenticated');
});

it('refuses /auth/me without a log-in', function () {
    $this->getJson('/api/v1/auth/me')
        ->assertStatus(401)
        ->assertExactJson(['error' => ['code' => 'unauthenticated', 'message' => 'Log in to continue.']]);
});
