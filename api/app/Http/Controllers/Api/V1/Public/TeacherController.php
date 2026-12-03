<?php

namespace App\Http\Controllers\Api\V1\Public;

use App\Http\Controllers\Controller;
use App\Http\Resources\TeacherResource;
use App\Models\Staff;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class TeacherController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return TeacherResource::collection(
            Staff::where('show_on_website', true)
                ->orderByRaw('sort_order IS NULL, sort_order') // MySQL sorts NULL first otherwise
                ->orderBy('id')
                ->get()
        );
    }
}
