<?php

namespace Database\Seeders;

use App\Models\GalleryItem;
use App\Models\Notice;
use App\Models\Role;
use App\Models\Staff;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Imports the website content of the old pages (teachers, gallery, notices) from
 * database/data/website-content.json, written by tools/extract-content.mjs.
 *
 * Run by hand: php artisan db:seed --class=WebsiteContentSeeder
 * Not part of DatabaseSeeder: tests seed on every run and need empty content tables.
 * Adds missing rows only; it never overwrites a row an admin may have edited.
 */
class WebsiteContentSeeder extends Seeder
{
    public const FILE = 'data/website-content.json';

    /** @return array{notices: int, staff: int, gallery_items: int} rows added */
    public function run(): array
    {
        $owner = User::where('role_id', Role::where('code', 'superadmin')->value('id'))->orderBy('id')->value('id')
            ?? throw new RuntimeException('Create the Super Admin account first: the imported notices and photos need an owner (created_by).');

        $content = json_decode(file_get_contents(database_path(self::FILE)), true, flags: JSON_THROW_ON_ERROR);
        $added = ['notices' => 0, 'staff' => 0, 'gallery_items' => 0];

        DB::transaction(function () use ($content, $owner, &$added) {
            foreach ($content['notices'] as $row) {
                $notice = Notice::firstOrCreate(['title_bn' => $row['title_bn']], [
                    'title_en' => $row['title_en'],
                    'audience' => 'public',
                    'published_at' => $row['published_at'],
                    'created_by' => $owner,
                ]);
                $added['notices'] += (int) $notice->wasRecentlyCreated;
            }

            foreach ($content['staff'] as $row) {
                $staff = Staff::firstOrCreate(['name_en' => $row['name_en']], $row + ['show_on_website' => true]);
                $added['staff'] += (int) $staff->wasRecentlyCreated;
            }

            // The gallery lists newest id first, so insert the page's last photo first.
            foreach (array_reverse($content['gallery_items']) as $row) {
                $item = GalleryItem::firstOrCreate(['path_or_url' => $row['path_or_url']], [
                    'kind' => $row['kind'],
                    'caption_bn' => $row['caption_bn'],
                    'caption_en' => $row['caption_en'],
                    'category' => $row['category'],
                    'created_by' => $owner,
                ]);
                $added['gallery_items'] += (int) $item->wasRecentlyCreated;
            }
        });

        $this->command?->info('Added: '.json_encode($added));

        return $added;
    }
}
