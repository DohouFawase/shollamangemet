<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Schools\Models\School;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SchoolGradeSetting extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'regime', 'default_maximum_score', 'evaluation_types', 'evaluation_counts',
        'grading_rules', 'rounding_rules', 'ranking_rules',
    ];

    protected function casts(): array
    {
        return [
            'default_maximum_score' => 'decimal:2', 'evaluation_types' => 'array', 'evaluation_counts' => 'array',
            'grading_rules' => 'array', 'rounding_rules' => 'array', 'ranking_rules' => 'array',
        ];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }
}
