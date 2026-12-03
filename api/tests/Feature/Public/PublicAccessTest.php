<?php

it('needs no log-in', function (string $path) {
    $this->getJson($path)->assertOk();
})->with(['/api/v1/notices', '/api/v1/teachers', '/api/v1/gallery']);

it('refuses writes with 405 in the error shape', function (string $path) {
    $this->postJson($path)->assertStatus(405)->assertJsonPath('error.code', 'method_not_allowed');
})->with(['/api/v1/notices', '/api/v1/teachers', '/api/v1/gallery']);

it('limits each IP to 60 requests a minute', function () {
    foreach (range(1, 60) as $i) {
        $this->getJson('/api/v1/teachers')->assertOk();
    }

    $this->getJson('/api/v1/teachers')
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('error.code', 'too_many_requests');
});
