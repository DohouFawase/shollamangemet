<?php

namespace App\Models\Domain\Teachers\Models;

use App\Models\Domain\Schools\Models\SchoolMembership;
use Database\Factories\Domain\Teachers\Models\TeacherProfileFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeacherProfile extends Model
{
    /** @use HasFactory<TeacherProfileFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_membership_id', 'phone', 'address', 'qualifications', 'specialties', 'professional_status',
        'hired_on', 'left_on', 'notes',
    ];

    protected function casts(): array
    {
        return ['qualifications' => 'array', 'specialties' => 'array', 'hired_on' => 'date', 'left_on' => 'date'];
    }

    public function schoolMembership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class);
    }

    public function availabilities(): HasMany
    {
        return $this->hasMany(TeacherAvailability::class, 'school_membership_id', 'school_membership_id');
    }

    public function teacherAvailabilities(): HasMany
    {
        return $this->availabilities();
    }

    public function teacherAvailability(): HasMany
    {
        return $this->availabilities();
    }
}
