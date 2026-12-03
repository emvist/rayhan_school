<?php

use App\Models\GalleryItem;
use App\Models\Notice;
use App\Models\Staff;
use App\Models\User;
use Database\Seeders\WebsiteContentSeeder;

function content(): array
{
    return json_decode(file_get_contents(database_path(WebsiteContentSeeder::FILE)), true);
}

it('stops without a Super Admin', function () {
    expect(fn () => (new WebsiteContentSeeder)->run())->toThrow(RuntimeException::class, 'Super Admin');
    expect(Staff::count() + Notice::count() + GalleryItem::count())->toBe(0);
});

it('imports the old pages and shows them in page order', function () {
    $admin = User::factory()->role('superadmin')->create();

    expect((new WebsiteContentSeeder)->run())->toBe(['notices' => 3, 'staff' => 52, 'gallery_items' => 69]);

    $data = content();
    expect($this->getJson('/api/v1/teachers')->json('data.*.name_en'))->toBe(array_column($data['staff'], 'name_en'))
        ->and($this->getJson('/api/v1/gallery')->json('data.*.url'))->toBe(array_column($data['gallery_items'], 'path_or_url'))
        ->and($this->getJson('/api/v1/notices')->json('data.*.title_bn'))->toBe(array_column($data['notices'], 'title_bn'))
        ->and(GalleryItem::where('created_by', '!=', $admin->id)->count())->toBe(0);

    $first = $this->getJson('/api/v1/teachers')->json('data.0');
    expect($first)->toMatchArray([
        'name_bn' => 'মোহাম্মদ আল-মামুন',
        'designation_bn' => 'সহকারী অধ্যাপক',
        'designation_en' => 'Assistant Professor',
        'department_bn' => 'গণিত',
        'group' => 'senior',
    ]);
});

it('adds nothing on a second run and keeps edits', function () {
    User::factory()->role('superadmin')->create();
    (new WebsiteContentSeeder)->run();

    Staff::where('sort_order', 1)->update(['designation' => 'Associate Professor']);

    expect((new WebsiteContentSeeder)->run())->toBe(['notices' => 0, 'staff' => 0, 'gallery_items' => 0])
        ->and(Staff::count())->toBe(52)
        ->and(Staff::where('sort_order', 1)->value('designation'))->toBe('Associate Professor');
});

it('has unique keys in the content file', function () {
    $data = content();

    foreach (['staff' => 'name_en', 'gallery_items' => 'path_or_url', 'notices' => 'title_bn'] as $list => $key) {
        $values = array_column($data[$list], $key);
        expect(count(array_unique($values)))->toBe(count($values), "{$list}.{$key}");
    }
});
