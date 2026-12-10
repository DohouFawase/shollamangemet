<?php

namespace App\Models\Domain\Schools\Models;

use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Classes\Models\SchoolRoom;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Grades\Models\SchoolGradeSetting;
use App\Models\Domain\Subjects\Models\Subject;
use Database\Factories\Domain\Schools\Models\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'name', 'slug', 'status', 'logo_path', 'school_type', 'phone', 'email', 'website', 'address_line', 'city',
    'commune', 'department', 'country', 'director_name', 'director_phone', 'director_email', 'promoter_name',
    'promoter_phone', 'promoter_email', 'archived_at',
])]
class School extends Model
{
    /** @use HasFactory<SchoolFactory> */
    use HasFactory, HasUuids;

    public function memberships(): HasMany
    {
        return $this->hasMany(SchoolMembership::class);
    }

    public function authSettings(): HasOne
    {
        return $this->hasOne(SchoolAuthSettings::class)->withDefault([
            'student_identifier_login_enabled' => true,
            'student_email_login_enabled' => true,
            'student_accounts_enabled' => true,
            'temporary_password_change_required' => true,
            'homework_submissions_enabled' => true,
        ]);
    }

    public function gradeSettings(): HasOne
    {
        return $this->hasOne(SchoolGradeSetting::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function enrollment(): HasMany
    {
        return $this->enrollments();
    }

    public function levels(): HasMany
    {
        return $this->hasMany(SchoolLevel::class);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function schoolClasses(): HasMany
    {
        return $this->classes();
    }

    public function schoolClass(): HasMany
    {
        return $this->classes();
    }

    public function rooms(): HasMany
    {
        return $this->hasMany(SchoolRoom::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function timetables(): HasMany
    {
        return $this->hasMany(Timetable::class);
    }

    public function teachers(): HasMany
    {
        return $this->memberships()->whereHas('teacherProfile');
    }

    public function teacherProfiles(): HasManyThrough
    {
        return $this->hasManyThrough(TeacherProfile::class, SchoolMembership::class, 'school_id', 'school_membership_id', 'id', 'id');
    }

    public function schoolRooms(): HasMany
    {
        return $this->rooms();
    }

    public function schoolRoom(): HasMany
    {
        return $this->rooms();
    }
}
