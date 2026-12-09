<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Academics\Models\AcademicPeriod;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Subjects\Models\Subject;
use Database\Factories\Domain\Grades\Models\EvaluationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'school_id', 'academic_year_id', 'academic_period_id', 'school_class_id', 'subject_id', 'name', 'type',
        'teacher_membership_id', 'sequence_number', 'status', 'created_by_user_id', 'published_at', 'closed_at',
        'scheduled_at', 'maximum_score', 'coefficient', 'description',
    ];

    protected function casts(): array
    {
        return [
            'scheduled_at' => 'datetime', 'published_at' => 'datetime', 'closed_at' => 'datetime', 'maximum_score' => 'decimal:2',
            'coefficient' => 'decimal:2',
        ];
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacherMembership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }
}
