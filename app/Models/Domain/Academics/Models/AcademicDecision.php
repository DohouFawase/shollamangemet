<?php

namespace App\Models\Domain\Academics\Models;

use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AcademicDecision extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'academic_year_id', 'enrollment_id', 'decision', 'next_school_class_id', 'comment',
        'decided_by_user_id', 'decided_at',
    ];

    protected function casts(): array
    {
        return ['decided_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function nextSchoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'next_school_class_id');
    }
}
