<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Academics\Models\AcademicPeriod;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Enrollments\Models\Enrollment;
use Database\Factories\Domain\Grades\Models\BulletinFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bulletin extends Model
{
    /** @use HasFactory<BulletinFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_id', 'academic_year_id', 'academic_period_id', 'enrollment_id', 'file_path', 'status', 'snapshot',
        'average', 'rank', 'generated_by_user_id', 'validated_by_user_id', 'validated_at', 'published_at',
    ];

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'average' => 'decimal:3', 'validated_at' => 'datetime', 'published_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }
}
