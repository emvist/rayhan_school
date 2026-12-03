<?php

use App\Http\Controllers\Api\V1\Public\NoticeController;
use App\Models\Notice;

it('lists only public, published, past notices, newest first', function () {
    $old = Notice::factory()->create(['published_at' => now()->subDays(5)]);
    $new = Notice::factory()->create(['published_at' => now()->subHour()]);
    Notice::factory()->draft()->create();
    Notice::factory()->create(['published_at' => now()->addDay()]);
    Notice::factory()->create(['audience' => 'students']);
    Notice::factory()->create(['audience' => 'staff']);

    $this->getJson('/api/v1/notices')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$new->id, $old->id])
        ->assertJsonPath('meta.total', 2);
});

it('sends both languages, exact fields and ISO 8601 times with an offset', function () {
    Notice::factory()->create([
        'title_bn' => 'বার্ষিক ক্রীড়া প্রতিযোগিতা ২০২৬',
        'title_en' => null,
        'body_bn' => 'সকল শিক্ষার্থীকে উপস্থিত থাকতে হবে।',
        'attachment' => 'notices/sports.pdf',
        'published_at' => '2026-11-07 04:00:00',
    ]);

    $item = $this->getJson('/api/v1/notices')->assertOk()->json('data.0');

    expect(array_keys($item))->toBe(['id', 'title_bn', 'title_en', 'body_bn', 'body_en', 'attachment_url', 'published_at'])
        ->and($item['title_bn'])->toBe('বার্ষিক ক্রীড়া প্রতিযোগিতা ২০২৬')
        ->and($item['body_bn'])->toBe('সকল শিক্ষার্থীকে উপস্থিত থাকতে হবে।')
        ->and($item['title_en'])->toBeNull()
        ->and($item['attachment_url'])->toEndWith('/storage/notices/sports.pdf')
        ->and($item['published_at'])->toBe('2026-11-07T04:00:00+00:00');
});

it('pages the list', function () {
    Notice::factory()->count(NoticeController::PER_PAGE + 3)->create();

    $this->getJson('/api/v1/notices?page=2')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonPath('meta.current_page', 2)
        ->assertJsonPath('meta.per_page', NoticeController::PER_PAGE);
});

it('shows one website notice', function () {
    $notice = Notice::factory()->create();

    $this->getJson("/api/v1/notices/{$notice->id}")
        ->assertOk()
        ->assertJsonPath('data.id', $notice->id);
});

it('hides drafts, future and non-public notices with 404', function (array $state) {
    $notice = Notice::factory()->create($state);

    $this->getJson("/api/v1/notices/{$notice->id}")
        ->assertNotFound()
        ->assertExactJson(['error' => ['code' => 'not_found', 'message' => 'The requested resource was not found.']]);
})->with([
    'draft' => [['published_at' => null]],
    'future' => [['published_at' => now()->addHour()]],
    'students' => [['audience' => 'students']],
    'staff' => [['audience' => 'staff']],
]);

it('answers a missing or non-numeric id with 404', function () {
    $this->getJson('/api/v1/notices/999999')->assertNotFound()->assertJsonPath('error.code', 'not_found');
    $this->getJson('/api/v1/notices/abc')->assertNotFound()->assertJsonPath('error.code', 'not_found');
});
