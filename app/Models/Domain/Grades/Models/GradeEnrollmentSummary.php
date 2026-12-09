<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GradeEnrollmentSummary extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'school_class_id', 'academic_year_id', 'academic_period_id', 'enrollment_id', 'scope_key',
        'average', 'total_points', 'coefficient_total', 'evaluated_subject_count', 'rank', 'calculated_at',
    ];

    protected function casts(): array
    {
        return ['average' => 'decimal:3', 'total_points' => 'decimal:3', 'coefficient_total' => 'decimal:3', 'calculated_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
