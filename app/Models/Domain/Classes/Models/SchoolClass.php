<?php

namespace App\Models\Domain\Classes\Models;

use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\SchoolLevel;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Subjects\Models\ClassSubject;
use App\Models\Domain\Timetables\Models\Timetable;
use Database\Factories\Domain\Classes\Models\SchoolClassFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_id', 'academic_year_id', 'name', 'level', 'school_level_id', 'capacity', 'teacher_membership_id',
        'room_id', 'teacher_subject_limit', 'status', 'archived_at',
    ];

    protected function casts(): array
    {
        return ['capacity' => 'integer', 'teacher_subject_limit' => 'integer', 'archived_at' => 'datetime'];
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function schoolLevel(): BelongsTo
    {
        return $this->belongsTo(SchoolLevel::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function responsibleTeacher(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(SchoolRoom::class);
    }

    public function changesFrom(): HasMany
    {
        return $this->hasMany(ClassChange::class, 'from_school_class_id');
    }

    public function changesTo(): HasMany
    {
        return $this->hasMany(ClassChange::class, 'to_school_class_id');
    }

    public function subjectAssignments(): HasMany
    {
        return $this->hasMany(ClassSubject::class);
    }

    public function classSubject(): HasMany
    {
        return $this->subjectAssignments();
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class);
    }
}
