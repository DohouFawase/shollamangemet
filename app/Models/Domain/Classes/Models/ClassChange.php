<?php

namespace App\Models\Domain\Classes\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassChange extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'academic_year_id', 'enrollment_id', 'from_school_class_id', 'from_class_name',
        'to_school_class_id', 'to_class_name', 'reason', 'changed_by_user_id',
    ];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function fromClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'from_school_class_id');
    }

    public function toClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'to_school_class_id');
    }
}
