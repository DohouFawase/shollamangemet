<?php

namespace App\Models\Domain\University\Models;

use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends UniversityRecord
{
    protected $table = 'programs';

    public function departments(): BelongsToMany
    {
        return $this->belongsToMany(Department::class, 'department_program')->withPivot(['school_id', 'is_primary'])->withTimestamps();
    }

    public function levels(): HasMany
    {
        return $this->hasMany(AcademicLevel::class);
    }

    public function teachingUnits(): HasMany
    {
        return $this->hasMany(TeachingUnit::class);
    }

    public function studentPrograms(): HasMany
    {
        return $this->hasMany(ProgramEnrollment::class);
    }
}
