<?php

namespace App\Models\Domain\Students\Models;

use App\Models\Domain\Documents\Models\Document;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Parents\Models\ParentStudent;
use Database\Factories\Domain\Students\Models\StudentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Student extends Model
{
    /** @use HasFactory<StudentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['first_name', 'last_name', 'date_of_birth', 'gender', 'birth_place', 'photo_path'];

    protected function casts(): array
    {
        return ['date_of_birth' => 'date'];
    }

    public function profile(): HasOne
    {
        return $this->hasOne(StudentProfile::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public function parentLinks(): HasMany
    {
        return $this->hasMany(ParentStudent::class);
    }

    public function schoolIdentifiers(): HasMany
    {
        return $this->hasMany(StudentIdentifier::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(Document::class);
    }
}
