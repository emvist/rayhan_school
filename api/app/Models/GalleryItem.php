<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['kind', 'path_or_url', 'caption_bn', 'caption_en', 'category', 'taken_on', 'created_by'])]
class GalleryItem extends Model
{
    use HasFactory;

    /** `category` holds one or more of these, space-separated. */
    public const CATEGORIES = ['events', 'science', 'culture', 'classroom', 'preprimary', 'archive'];

    public $timestamps = false;

    protected function casts(): array
    {
        return ['taken_on' => 'date'];
    }

    /** @return list<string> */
    public function categories(): array
    {
        return array_values(array_filter(explode(' ', (string) $this->category)));
    }
}
