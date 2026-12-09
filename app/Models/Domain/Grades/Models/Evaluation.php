<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Academics\Models\AcademicPeriod;
use App\Models\Domain\Academics\Models\AcademicYear;
use Database\Factories\Domain\Grades\Models\EvaluationFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'school_id', 'academic_year_id', 'academic_period_id', 'school_class_id', 'subject_id', 'name', 'type',
        'scheduled_at', 'maximum_score', 'coefficient', 'description',
    ];

    protected function casts(): array
    {
        return ['scheduled_at' => 'datetime', 'maximum_score' => 'decimal:2', 'coefficient' => 'decimal:2'];
    }

    public function academicPeriod(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }
}
