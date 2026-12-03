<?php

use App\Models\AuditLog;
use App\Models\Staff;
use App\Models\User;
use App\Services\AuditLogger;

it('logs a successful log-in and log-out', function () {
    $user = User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);

    $token = $this->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass', 'device_name' => 'phone'])
        ->assertOk()->json('token');
    $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

    $rows = AuditLog::orderBy('id')->get();

    expect($rows->pluck('action')->all())->toBe(['auth.login', 'auth.logout'])
        ->and($rows->pluck('user_id')->unique()->all())->toBe([$user->id])
        ->and($rows[0]->entity)->toBe('users')
        ->and($rows[0]->entity_id)->toBe((string) $user->id)
        ->and($rows[0]->details)->toBe(['method' => 'token'])
        ->and($rows[0]->ip)->toBe('127.0.0.1');
});

it('logs failed log-ins with an internal reason', function (string $username, string $password, string $reason, bool $known) {
    User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);
    User::factory()->inactive()->create(['username' => 'gone', 'password' => 'secret-pass']);

    $this->postJson('/api/v1/auth/login', ['username' => $username, 'password' => $password, 'device_name' => 'x'])
        ->assertStatus(401);

    $row = AuditLog::sole();
    expect($row->action)->toBe('auth.login_failed')
        ->and($row->user_id)->toBeNull()
        ->and($row->details)->toEqual(['username' => $username, 'reason' => $reason])
        ->and($row->entity_id !== null)->toBe($known);
})->with([
    'unknown user' => ['nobody', 'x', 'unknown_user', false],
    'wrong password' => ['teach1', 'wrong', 'wrong_password', true],
    'inactive' => ['gone', 'secret-pass', 'inactive', true],
]);

it('logs a password change without the passwords', function () {
    $user = User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);
    $token = $this->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass', 'device_name' => 'x'])->json('token');

    $this->withToken($token)->postJson('/api/v1/auth/password', [
        'current_password' => 'secret-pass',
        'password' => 'new-pass-123',
        'password_confirmation' => 'new-pass-123',
    ])->assertOk();

    $row = AuditLog::where('action', 'auth.password_change')->sole();
    expect($row->user_id)->toBe($user->id)
        ->and($row->details)->toBeNull();
});

it('never stores a secret, at any depth', function () {
    $staff = Staff::create(['name_en' => 'T', 'designation' => 'Teacher']);

    $row = app(AuditLogger::class)->log('staff.update', $staff, [
        'name_en' => ['from' => 'T', 'to' => 'Tamim'],
        'nid' => ['from' => null, 'to' => '19901234567890123'],
        'Password' => 'plain',
        'meta' => ['token' => 'abc', 'remember_token' => 'def', 'note' => 'ok'],
    ]);

    $raw = AuditLog::whereKey($row->id)->toBase()->value('details');

    expect($row->fresh()->details)->toEqual([
        'name_en' => ['from' => 'T', 'to' => 'Tamim'],
        'meta' => ['note' => 'ok'],
    ])
        ->and($raw)->not->toContain('19901234567890123')
        ->and($raw)->not->toContain('plain')
        ->and($raw)->not->toContain('abc')
        ->and($row->entity)->toBe('staff');
});

it('keeps secrets out of every log-in audit row', function () {
    User::factory()->create(['username' => 'teach1', 'password' => 'secret-pass']);

    $this->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'wrong-guess', 'device_name' => 'x']);
    $token = $this->postJson('/api/v1/auth/login', ['username' => 'teach1', 'password' => 'secret-pass', 'device_name' => 'x'])->json('token');

    $all = AuditLog::toBase()->pluck('details')->implode(' ');

    expect($all)->not->toContain('wrong-guess')
        ->and($all)->not->toContain('secret-pass')
        ->and($all)->not->toContain(explode('|', $token)[1]);
});
