<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeSubjectAverage extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'school_class_id', 'academic_year_id', 'academic_period_id', 'enrollment_id',
        'subject_id', 'scope_key', 'average', 'weighted_points', 'subject_coefficient', 'evaluated_count',
        'rank', 'calculated_at',
    ];

    protected function casts(): array
    {
        return ['average' => 'decimal:3', 'weighted_points' => 'decimal:3', 'subject_coefficient' => 'decimal:3', 'calculated_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
