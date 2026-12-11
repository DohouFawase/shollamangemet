<?php

namespace App\Models\Domain\University\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicLevel extends UniversityRecord
{
    protected $table = 'academic_levels';

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function teachingUnits(): HasMany
    {
        return $this->hasMany(TeachingUnit::class);
    }
}
