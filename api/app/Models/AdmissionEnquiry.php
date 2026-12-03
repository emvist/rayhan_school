<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['student_name', 'guardian_name', 'class_code', 'version', 'phone', 'dob', 'note'])]
class AdmissionEnquiry extends Model
{
    public const UPDATED_AT = null;

    protected function casts(): array
    {
        return ['dob' => 'date', 'created_at' => 'datetime'];
    }
}
