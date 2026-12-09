<?php

namespace App\Models\Domain\Students\Models;

use App\Models\Domain\Schools\Models\School;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StudentIdentifier extends Model
{
    use HasUuids;

    protected $table = 'school_student_identifiers';

    protected $fillable = ['school_id', 'student_id', 'identifier', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
