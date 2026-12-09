<?php

namespace App\Models\Domain\Subjects\Models;

use Database\Factories\Domain\Subjects\Models\SubjectFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Subject extends Model
{
    /** @use HasFactory<SubjectFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'name', 'code', 'description', 'status', 'archived_at'];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime'];
    }

    public function levelSettings(): HasMany
    {
        return $this->hasMany(SubjectLevel::class);
    }

    public function classAssignments(): HasMany
    {
        return $this->hasMany(ClassSubject::class);
    }
}
