<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['user_id', 'name_bn', 'name_en', 'designation', 'designation_bn', 'department', 'department_bn', 'qualification', 'training', 'phone', 'nid', 'photo_path', 'show_on_website', 'sort_order', 'website_group'])]
#[Hidden(['nid'])] // Privacy rule: NID is never serialized; only the Super Admin sees it, through an explicit field.
class Staff extends Model
{
    use HasFactory;

    protected $table = 'staff';

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'nid' => 'encrypted',
            'show_on_website' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
