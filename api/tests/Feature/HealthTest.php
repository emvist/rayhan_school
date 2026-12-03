<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

it('returns ok from the health endpoint', function () {
    $this->getJson('/api/v1/health')
        ->assertOk()
        ->assertExactJson(['status' => 'ok']);
});

it('returns the error shape for an unknown API path', function () {
    $this->getJson('/api/v1/does-not-exist')
        ->assertNotFound()
        ->assertExactJson(['error' => [
            'code' => 'not_found',
            'message' => 'The requested resource was not found.',
        ]]);
});

it('returns the error shape for a wrong method', function () {
    $this->postJson('/api/v1/health')
        ->assertStatus(405)
        ->assertJsonPath('error.code', 'method_not_allowed');
});

it('hides server errors behind the error shape', function () {
    Route::get('/api/v1/_boom', fn () => throw new RuntimeException('secret detail'));

    $this->getJson('/api/v1/_boom')
        ->assertStatus(500)
        ->assertExactJson(['error' => [
            'code' => 'server_error',
            'message' => 'Something went wrong on the server.',
        ]]);
});

it('runs on the MySQL test database', function () {
    expect(DB::connection()->getDriverName())->toBe('mysql')
        ->and(DB::connection()->getDatabaseName())->toBe('rayhan_school_test');
});
