<?php

namespace App\Models\Domain\University\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TeachingUnit extends UniversityRecord
{
    protected $table = 'teaching_units';

    public function elements(): HasMany
    {
        return $this->hasMany(TeachingElement::class);
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(Program::class);
    }

    public function academicLevel(): BelongsTo
    {
        return $this->belongsTo(AcademicLevel::class);
    }
}
