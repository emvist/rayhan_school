<?php

namespace App\Http\Resources;

use App\Models\GalleryItem;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin GalleryItem */
class GalleryItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'kind' => $this->kind,
            'url' => PublicUrl::for($this->path_or_url),
            'caption_bn' => $this->caption_bn,
            'caption_en' => $this->caption_en,
            'categories' => $this->categories(),
            'taken_on' => $this->taken_on?->toDateString(),
        ];
    }
}
