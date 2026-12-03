<?php

namespace App\Http\Resources;

use App\Models\Staff;
use App\Support\PublicUrl;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Public website view of a staff member. Never add phone, nid or user_id here.
 *
 * @mixin Staff
 */
class TeacherResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name_bn' => $this->name_bn,
            'name_en' => $this->name_en,
            'designation_bn' => $this->designation_bn,
            'designation_en' => $this->designation,
            'department_bn' => $this->department_bn,
            'department_en' => $this->department,
            'qualification' => $this->qualification,
            'training' => $this->training,
            'group' => $this->website_group,
            'photo_url' => PublicUrl::for($this->photo_path),
        ];
    }
}
