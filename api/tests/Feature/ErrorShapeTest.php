<?php

use App\Models\User;
use Illuminate\Support\Facades\Route;

// ARCHITECTURE rule 6: every API error is { "error": { "code", "message" } } with these statuses.
it('uses the error shape for every status', function (int $status, string $code) {
    Route::get('/api/v1/_status/{status}', fn (int $status) => abort($status));

    $response = $this->getJson("/api/v1/_status/{$status}")->assertStatus($status);

    expect($response->json())->toHaveKeys(['error.code', 'error.message'])
        ->and(array_keys($response->json()))->toBe(['error'])
        ->and(array_keys($response->json('error')))->toBe(['code', 'message'])
        ->and($response->json('error.code'))->toBe($code)
        ->and($response->json('error.message'))->toBeString()->not->toBeEmpty();
})->with([
    [400, 'bad_request'],
    [401, 'unauthenticated'],
    [403, 'forbidden'],
    [404, 'not_found'],
    [405, 'method_not_allowed'],
    [409, 'conflict'],
    [419, 'csrf_mismatch'],
    [429, 'too_many_requests'],
    [500, 'server_error'],
    [502, 'server_error'],
    [503, 'service_unavailable'],
]);

it('never passes on the message of a 5xx abort', function () {
    Route::get('/api/v1/_abort', fn () => abort(502, 'upstream at 10.0.0.5 refused'));

    expect($this->getJson('/api/v1/_abort')->assertStatus(502)->getContent())
        ->not->toContain('10.0.0.5');
});

it('adds only the field errors on 422', function () {
    $response = $this->postJson('/api/v1/auth/login', [])->assertStatus(422);

    expect(array_keys($response->json('error')))->toBe(['code', 'message', 'fields'])
        ->and($response->json('error.code'))->toBe('validation_failed')
        ->and(array_keys($response->json('error.fields')))->toContain('username', 'password');
});

it('answers an unknown model id with 404 not_found', function () {
    Route::get('/api/v1/_user/{user}', fn (User $user) => $user)->middleware('api');

    $this->getJson('/api/v1/_user/999999')
        ->assertNotFound()
        ->assertJsonPath('error.code', 'not_found');
});

it('never leaks exception details, even in debug mode', function () {
    config(['app.debug' => true]);
    Route::get('/api/v1/_boom', fn () => throw new RuntimeException('DB password is 123'));

    $body = $this->getJson('/api/v1/_boom')->assertStatus(500)->getContent();

    expect($body)->not->toContain('DB password')
        ->and($body)->not->toContain('trace')
        ->and($body)->not->toContain('RuntimeException');
});
