<?php

namespace App\Models\Domain\University\Models;

use Illuminate\Database\Eloquent\Relations\HasMany;

class Faculty extends UniversityRecord
{
    protected $table = 'faculties';

    public function departments(): HasMany
    {
        return $this->hasMany(Department::class);
    }
}
