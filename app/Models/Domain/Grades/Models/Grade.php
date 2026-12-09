<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Database\Factories\Domain\Grades\Models\GradeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Grade extends Model
{
    /** @use HasFactory<GradeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'enrollment_id', 'evaluation_id', 'score', 'maximum_score', 'recorded_at'];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
