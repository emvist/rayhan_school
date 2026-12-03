<?php

use App\Models\AdmissionEnquiry;
use App\Models\ContactMessage;

function contact(array $overrides = []): array
{
    return array_merge([
        'name' => 'রফিকুল ইসলাম',
        'phone' => '01911223344',
        'topic' => 'fees',
        'message' => 'বেতন পরিশোধের শেষ তারিখ কবে?',
    ], $overrides);
}

it('stores a message and answers 201', function () {
    $this->postJson('/api/v1/contact-messages', contact())
        ->assertCreated()
        ->assertExactJson(['data' => ['status' => 'received']]);

    $row = ContactMessage::sole();
    expect($row->message)->toBe('বেতন পরিশোধের শেষ তারিখ কবে?')
        ->and($row->topic)->toBe('fees')
        ->and($row->is_read)->toBeFalse();
});

it('allows no topic', function () {
    $this->postJson('/api/v1/contact-messages', contact(['topic' => null]))->assertCreated();
});

it('refuses bad input with field errors', function (array $overrides, string $field) {
    $this->postJson('/api/v1/contact-messages', contact($overrides))
        ->assertStatus(422)
        ->assertJsonStructure(['error' => ['code', 'message', 'fields' => [$field]]]);

    expect(ContactMessage::count())->toBe(0);
})->with([
    'no name' => [['name' => ''], 'name'],
    'no phone' => [['phone' => ''], 'phone'],
    'bad phone' => [['phone' => 'call me'], 'phone'],
    'bad topic' => [['topic' => 'complaint'], 'topic'],
    'no message' => [['message' => '   '], 'message'],
    'long message' => [['message' => str_repeat('a', 2001)], 'message'],
]);

it('answers a filled honeypot the same way but stores nothing', function () {
    $this->postJson('/api/v1/contact-messages', contact(['website' => 'x']))->assertCreated();

    expect(ContactMessage::count())->toBe(0);
});

it('allows 5 form posts per 10 minutes per IP, across both forms', function () {
    foreach (range(1, 3) as $i) {
        $this->postJson('/api/v1/contact-messages', contact())->assertCreated();
    }
    foreach (range(1, 2) as $i) {
        $this->postJson('/api/v1/admission-enquiries', [
            'student_name' => 'A', 'guardian_name' => 'B', 'class_code' => 'I', 'phone' => '01711223344',
        ])->assertCreated();
    }

    $this->postJson('/api/v1/contact-messages', contact())
        ->assertStatus(429)
        ->assertHeader('Retry-After')
        ->assertJsonPath('error.code', 'too_many_requests');

    expect(ContactMessage::count() + AdmissionEnquiry::count())->toBe(5);

    $this->travel(11)->minutes();
    $this->postJson('/api/v1/contact-messages', contact())->assertCreated();
});

it('keeps page reads and form posts on separate counters', function () {
    foreach (range(1, 10) as $i) {
        $this->getJson('/api/v1/teachers')->assertOk();
    }

    $this->postJson('/api/v1/contact-messages', contact())->assertCreated();
});

it('needs the CSRF token when posted from the website', function () {
    // Laravel skips CSRF checks in tests; leave the "testing" environment for this one.
    app()->detectEnvironment(fn () => 'local');
    $site = ['Referer' => 'http://localhost:5173/contact', 'Origin' => 'http://localhost:5173'];

    $this->withHeaders($site)->postJson('/api/v1/contact-messages', contact())
        ->assertStatus(419)
        ->assertJsonPath('error.code', 'csrf_mismatch');

    $this->withSession(['_token' => 'csrf-test-token'])
        ->withHeaders($site + ['X-CSRF-TOKEN' => 'csrf-test-token'])
        ->postJson('/api/v1/contact-messages', contact())
        ->assertCreated();

    expect(ContactMessage::count())->toBe(1);
});
