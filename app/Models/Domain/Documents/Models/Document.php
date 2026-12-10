<?php

namespace App\Models\Domain\Documents\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Students\Models\Student;
use App\Models\User;
use Database\Factories\Domain\Documents\Models\DocumentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_id', 'student_id', 'enrollment_id', 'teacher_membership_id', 'title', 'category', 'file_path',
        'original_name', 'mime_type', 'file_size', 'parent_accessible', 'student_accessible', 'is_confidential',
        'uploaded_by_user_id', 'archived_at',
    ];

    protected function casts(): array
    {
        return [
            'parent_accessible' => 'boolean', 'student_accessible' => 'boolean', 'is_confidential' => 'boolean',
            'file_size' => 'integer', 'archived_at' => 'datetime',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function teacherMembership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }

    public function uploadedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by_user_id');
    }
}
