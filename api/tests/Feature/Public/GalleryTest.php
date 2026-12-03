<?php

use App\Models\GalleryItem;

it('lists every item with its categories, newest first', function () {
    $old = GalleryItem::factory()->create(['taken_on' => '2025-01-10', 'category' => 'archive']);
    $new = GalleryItem::factory()->create(['taken_on' => '2026-11-07', 'category' => 'classroom science', 'caption_bn' => 'বিজ্ঞান মেলা']);

    $response = $this->getJson('/api/v1/gallery')->assertOk()->assertJsonPath('data.*.id', [$new->id, $old->id]);

    expect(array_keys($response->json('data.0')))->toBe(['id', 'kind', 'url', 'caption_bn', 'caption_en', 'categories', 'taken_on'])
        ->and($response->json('data.0.categories'))->toBe(['classroom', 'science'])
        ->and($response->json('data.0.caption_bn'))->toBe('বিজ্ঞান মেলা')
        ->and($response->json('data.0.taken_on'))->toBe('2026-11-07')
        ->and($response->getContent())->not->toContain('created_by');
});

it('filters by a whole category word, including items with two', function () {
    $science = GalleryItem::factory()->create(['category' => 'science']);
    $both = GalleryItem::factory()->create(['category' => 'classroom science']);
    $pre = GalleryItem::factory()->create(['category' => 'preprimary']);
    GalleryItem::factory()->create(['category' => 'events']);

    $ids = $this->getJson('/api/v1/gallery?category=science')->assertOk()->json('data.*.id');
    expect($ids)->toEqualCanonicalizing([$science->id, $both->id]);

    $ids = $this->getJson('/api/v1/gallery?category=classroom')->assertOk()->json('data.*.id');
    expect($ids)->toBe([$both->id]);

    // "preprimary" must not match "primary"-like partial words, and vice versa.
    $ids = $this->getJson('/api/v1/gallery?category=preprimary')->assertOk()->json('data.*.id');
    expect($ids)->toBe([$pre->id]);
});

it('refuses an unknown category with 422 in the error shape', function (string $category) {
    $this->getJson('/api/v1/gallery?category='.urlencode($category))
        ->assertStatus(422)
        ->assertJsonPath('error.code', 'validation_failed')
        ->assertJsonStructure(['error' => ['fields' => ['category']]]);
})->with(['sports', 'scien', '%', "events' OR '1'='1"]);
