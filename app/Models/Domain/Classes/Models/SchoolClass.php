<?php

namespace App\Models\Domain\Classes\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Database\Factories\Domain\Classes\Models\SchoolClassFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SchoolClass extends Model
{
    /** @use HasFactory<SchoolClassFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'academic_year_id', 'name', 'level'];

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }
}
