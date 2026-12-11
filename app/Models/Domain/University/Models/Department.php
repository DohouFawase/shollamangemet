<?php

namespace App\Models\Domain\University\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Department extends UniversityRecord
{
    protected $table = 'departments';

    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    public function programs(): BelongsToMany
    {
        return $this->belongsToMany(Program::class, 'department_program')->withPivot(['school_id', 'is_primary'])->withTimestamps();
    }
}
