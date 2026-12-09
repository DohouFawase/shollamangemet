<?php

namespace App\Models\Domain\Academics\Models;

use App\Models\Domain\Grades\Models\Evaluation;
use Database\Factories\Domain\Academics\Models\AcademicYearFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AcademicYear extends Model
{
    /** @use HasFactory<AcademicYearFactory> */
    use HasFactory;

    use HasUuids;

    protected $fillable = [
        'school_id', 'name', 'starts_on', 'ends_on', 'status', 'grading_rules', 'rounding_rules', 'promotion_rules',
    ];

    protected function casts(): array
    {
        return [
            'starts_on' => 'date',
            'ends_on' => 'date',
            'grading_rules' => 'array',
            'rounding_rules' => 'array',
            'promotion_rules' => 'array',
        ];
    }

    public function periods(): HasMany
    {
        return $this->hasMany(AcademicPeriod::class);
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(AcademicDecision::class);
    }
}
