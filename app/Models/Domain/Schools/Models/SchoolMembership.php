<?php

namespace App\Models\Domain\Schools\Models;

use App\Models\Domain\Subjects\Models\ClassSubject;
use App\Models\Domain\Teachers\Models\TeacherAssignmentHistory;
use App\Models\Domain\Teachers\Models\TeacherProfile;
use App\Models\User;
use Database\Factories\Domain\Schools\Models\SchoolMembershipFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable(['user_id', 'school_id', 'status', 'joined_at'])]
class SchoolMembership extends Model
{
    /** @use HasFactory<SchoolMembershipFactory> */
    use HasFactory, HasUuids;

    protected function casts(): array
    {
        return ['joined_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function teacherProfile(): HasOne
    {
        return $this->hasOne(TeacherProfile::class);
    }

    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(ClassSubject::class, 'teacher_membership_id');
    }

    public function teachingAssignmentHistory(): HasMany
    {
        return $this->hasMany(TeacherAssignmentHistory::class);
    }
}
