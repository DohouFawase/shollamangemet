<?php

namespace App\Models\Domain\Parents\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentStudentPermission extends Model
{
    use HasUuids;

    protected $fillable = ['parent_student_id', 'school_id', 'permission', 'allowed', 'updated_by_user_id'];

    protected function casts(): array
    {
        return ['allowed' => 'boolean'];
    }

    public function parentStudent(): BelongsTo
    {
        return $this->belongsTo(ParentStudent::class);
    }
}
