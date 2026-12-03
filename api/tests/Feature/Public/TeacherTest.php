<?php

use App\Models\Staff;

it('lists website staff by sort order, unsorted last, then by id', function () {
    $c = Staff::factory()->create(['sort_order' => null]);
    $b = Staff::factory()->create(['sort_order' => 2]);
    $a = Staff::factory()->create(['sort_order' => 1]);
    $d = Staff::factory()->create(['sort_order' => null]);
    Staff::factory()->create(['show_on_website' => false, 'sort_order' => 0]);

    $this->getJson('/api/v1/teachers')
        ->assertOk()
        ->assertJsonPath('data.*.id', [$a->id, $b->id, $c->id, $d->id]);
});

it('sends only the public fields, never phone or NID', function () {
    Staff::factory()->create([
        'name_bn' => 'মোহাম্মদ আল-মামুন',
        'name_en' => 'Mohammad Al-Mamun',
        'designation_bn' => 'সহকারী অধ্যাপক',
        'designation' => 'Assistant Professor',
        'department_bn' => 'গণিত',
        'department' => 'Mathematics',
        'phone' => '01711223344',
        'nid' => '19901234567890123',
        'photo_path' => 'staff/mamun.jpg',
        'website_group' => 'senior',
    ]);

    $response = $this->getJson('/api/v1/teachers')->assertOk();
    $item = $response->json('data.0');

    expect(array_keys($item))->toBe(['id', 'name_bn', 'name_en', 'designation_bn', 'designation_en', 'department_bn', 'department_en', 'qualification', 'training', 'group', 'photo_url'])
        ->and($item['name_bn'])->toBe('মোহাম্মদ আল-মামুন')
        ->and($item['department_bn'])->toBe('গণিত')
        ->and($item['designation_en'])->toBe('Assistant Professor')
        ->and($item['group'])->toBe('senior')
        ->and($item['photo_url'])->toEndWith('/storage/staff/mamun.jpg')
        ->and($response->getContent())->not->toContain('01711223344')
        ->and($response->getContent())->not->toContain('19901234567890123')
        ->and($response->getContent())->not->toContain('user_id');
});

it('passes site paths and full URLs through unchanged', function (string $path) {
    Staff::factory()->create(['photo_path' => $path]);

    $this->getJson('/api/v1/teachers')->assertJsonPath('data.0.photo_url', $path);
})->with(['/assets/images/teachers/a.jpg', 'https://cdn.example.com/a.jpg']);

it('returns an empty list when no one is shown', function () {
    $this->getJson('/api/v1/teachers')->assertOk()->assertExactJson(['data' => []]);
});
