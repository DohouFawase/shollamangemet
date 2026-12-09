<?php

namespace App\Models\Domain\Enrollments\Models;

use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Attendance\Models\Attendance;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Grades\Models\Bulletin;
use App\Models\Domain\Grades\Models\Grade;
use App\Models\Domain\Homework\Models\HomeworkSubmission;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use Database\Factories\Domain\Enrollments\Models\EnrollmentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Enrollment extends Model
{
    /** @use HasFactory<EnrollmentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_id', 'student_id', 'academic_year_id', 'school_class_id', 'status', 'started_at', 'ended_at',
        'enrollment_number', 'rejection_reason', 'departure_reason', 'transferred_to_school', 'reviewed_by_user_id',
        'reviewed_at', 'registration_fee_amount', 'registration_fee_currency', 'registration_fee_status',
        'medical_information', 'archived_at',
    ];

    protected function casts(): array
    {
        return ['started_at' => 'datetime', 'ended_at' => 'datetime', 'archived_at' => 'datetime', 'medical_information' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function grades(): HasMany
    {
        return $this->hasMany(Grade::class);
    }

    public function bulletins(): HasMany
    {
        return $this->hasMany(Bulletin::class);
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    public function homeworkSubmissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    public function documentReviews(): HasMany
    {
        return $this->hasMany(EnrollmentDocumentReview::class);
    }
}
