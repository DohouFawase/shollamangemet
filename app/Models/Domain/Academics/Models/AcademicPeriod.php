<?php

namespace App\Models\Domain\Academics\Models;

use App\Models\Domain\Grades\Models\Evaluation;
use Database\Factories\Domain\Academics\Models\AcademicPeriodFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicPeriod extends Model
{
    /** @use HasFactory<AcademicPeriodFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_id', 'academic_year_id', 'name', 'type', 'starts_on', 'ends_on', 'grade_entry_deadline',
        'bulletin_publish_at', 'annual_weight', 'status', 'closed_at',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'grade_entry_deadline' => 'date',
            'bulletin_publish_at' => 'date',
            'closed_at' => 'datetime',
            'annual_weight' => 'decimal:3',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }
}
