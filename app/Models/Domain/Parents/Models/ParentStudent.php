<?php

namespace App\Models\Domain\Parents\Models;

use App\Models\Domain\Students\Models\Student;
use Database\Factories\Domain\Parents\Models\ParentStudentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParentStudent extends Model
{
    /** @use HasFactory<ParentStudentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'parent_profile_id', 'student_id', 'relationship_type', 'relationship_details', 'status', 'created_by_user_id',
        'is_primary_contact',
    ];

    protected function casts(): array
    {
        return ['is_primary_contact' => 'boolean'];
    }

    public function parentProfile(): BelongsTo
    {
        return $this->belongsTo(ParentProfile::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function permissions(): HasMany
    {
        return $this->hasMany(ParentStudentPermission::class);
    }

    public function permissionHistory(): HasMany
    {
        return $this->hasMany(ParentStudentPermissionHistory::class);
    }

    public function allows(string $permission, string $schoolId): bool
    {
        return $this->status === 'active'
            && (bool) $this->permissions()->where('school_id', $schoolId)
                ->where('permission', $permission)->value('allowed');
    }
}
