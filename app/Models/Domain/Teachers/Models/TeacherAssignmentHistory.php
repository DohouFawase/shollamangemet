<?php

namespace App\Models\Domain\Teachers\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TeacherAssignmentHistory extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'school_membership_id', 'class_subject_id', 'school_class_id', 'subject_id', 'class_name',
        'subject_name', 'action', 'details', 'changed_by_user_id',
    ];

    protected function casts(): array
    {
        return ['details' => 'array'];
    }
}
