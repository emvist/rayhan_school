<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\GalleryItemResource;
use App\Models\GalleryItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class GalleryController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $category = $request->validate([
            'category' => ['nullable', 'string', Rule::in(GalleryItem::CATEGORIES)],
        ])['category'] ?? null;

        return GalleryItemResource::collection(
            GalleryItem::query()
                // Whole-word match inside the space-separated list (the value is from the fixed list).
                ->when($category, fn ($q) => $q->whereRaw("CONCAT(' ', category, ' ') LIKE ?", ["% {$category} %"]))
                ->orderByDesc('taken_on')
                ->orderByDesc('id')
                ->get()
        );
    }
}
