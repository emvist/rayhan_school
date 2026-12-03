<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['title_bn', 'title_en', 'body_bn', 'body_en', 'attachment', 'audience', 'published_at', 'created_by'])]
class Notice extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** Public, published and not dated in the future. */
    public function scopeOnWebsite(Builder $query): void
    {
        $query->where('audience', 'public')
            ->whereNotNull('published_at')
            ->where('published_at', '<=', now());
    }
}
