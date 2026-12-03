<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class PublicUrl
{
    /**
     * A path that starts with "/" or "http" is already a URL (e.g. the website's /assets/...).
     * Any other path is a file on the public disk.
     */
    public static function for(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }

        if (str_starts_with($path, '/') || preg_match('#^https?://#i', $path)) {
            return $path;
        }

        return Storage::disk('public')->url($path);
    }
}
