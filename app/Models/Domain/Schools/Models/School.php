<?php

namespace App\Models\Domain\Schools\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Database\Factories\Domain\Schools\Models\SchoolFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function levels(): HasMany
    {
        return $this->hasMany(SchoolLevel::class);
    }
}
