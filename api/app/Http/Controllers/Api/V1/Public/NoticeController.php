<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\NoticeResource;
use App\Models\Notice;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class NoticeController extends Controller
{
    public const PER_PAGE = 10;

    public function index(): AnonymousResourceCollection
    {
        return NoticeResource::collection(
            Notice::onWebsite()->orderByDesc('published_at')->orderByDesc('id')->paginate(self::PER_PAGE)
        );
    }

    public function show(int $notice): NoticeResource
    {
        return new NoticeResource(Notice::onWebsite()->findOrFail($notice));
    }
}
