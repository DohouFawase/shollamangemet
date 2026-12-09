<?php

namespace App\Models\Domain\Parents\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class ParentStudentPermissionHistory extends Model
{
    use HasUuids;

    public const UPDATED_AT = null;

    protected $fillable = [
        'parent_student_id', 'school_id', 'permission', 'old_allowed', 'new_allowed', 'changed_by_user_id', 'reason', 'created_at',
    ];

    protected function casts(): array
    {
        return ['old_allowed' => 'boolean', 'new_allowed' => 'boolean', 'created_at' => 'datetime'];
    }
}
