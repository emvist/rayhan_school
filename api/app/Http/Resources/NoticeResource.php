<?php

namespace App\Http\Resources;

use App\Models\Notice;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Notice */
class NoticeResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title_bn' => $this->title_bn,
            'title_en' => $this->title_en,
            'body_bn' => $this->body_bn,
            'body_en' => $this->body_en,
            'attachment_url' => PublicUrl::for($this->attachment),
            'published_at' => $this->published_at?->toIso8601String(),
        ];
    }
}
