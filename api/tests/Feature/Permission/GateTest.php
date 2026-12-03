<?php

use App\Http\Middleware\EnsureAccountIsUsable;
use App\Models\User;
use Database\Seeders\RoleAndPermissionSeeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Route;

beforeEach(function () {
    // Stand-ins for the real admin routes (Phase 3 and 4), protected the same way.
    Route::middleware(['api', 'auth:sanctum', EnsureAccountIsUsable::class])->prefix('api/v1')->group(function () {
        Route::post('/_fees', fn () => ['ok' => true])->can('fees.collect');
        Route::get('/_users', fn () => ['ok' => true])->can('users.manage');
    });
});

it('follows the seeded matrix for every role and code', function (string $role) {
    $user = User::factory()->role($role)->create();
    $allowed = $role === 'superadmin'
        ? array_keys(RoleAndPermissionSeeder::PERMISSIONS)
        : RoleAndPermissionSeeder::MATRIX[$role];

    foreach (array_keys(RoleAndPermissionSeeder::PERMISSIONS) as $code) {
        expect(Gate::forUser($user)->allows($code))
            ->toBe(in_array($code, $allowed, true), "{$role} / {$code}");
    }
})->with(['superadmin', 'admin', 'teacher', 'accountant', 'student', 'guardian']);

it('denies an unknown code to everyone but the super admin', function () {
    expect(Gate::forUser(User::factory()->role('admin')->create())->allows('nuclear.launch'))->toBeFalse()
        ->and(Gate::forUser(User::factory()->role('superadmin')->create())->allows('nuclear.launch'))->toBeTrue();
});

it('follows a change in the matrix', function () {
    $teacher = User::factory()->role('teacher')->create();
    expect(Gate::forUser($teacher)->allows('fees.view'))->toBeFalse();

    $teacher->role->permissions()->attach(DB::table('permissions')->where('code', 'fees.view')->value('id'));

    // A fresh request loads a fresh user, so the new code applies at once.
    expect(Gate::forUser($teacher->fresh())->allows('fees.view'))->toBeTrue();
});

it('lets a route through only with the code', function (string $role, int $fees, int $users) {
    $this->actingAs(User::factory()->role($role)->create(), 'sanctum');

    $this->postJson('/api/v1/_fees')->assertStatus($fees);
    $this->getJson('/api/v1/_users')->assertStatus($users);
})->with([
    'accountant' => ['accountant', 200, 403],
    'teacher' => ['teacher', 403, 403],
    'admin' => ['admin', 200, 403],
    'superadmin' => ['superadmin', 200, 200],
    'student' => ['student', 403, 403],
]);

it('answers a missing permission in the error shape', function () {
    $this->actingAs(User::factory()->role('teacher')->create(), 'sanctum');

    $this->postJson('/api/v1/_fees')
        ->assertStatus(403)
        ->assertExactJson(['error' => ['code' => 'forbidden', 'message' => 'You do not have permission for this action.']]);
});
