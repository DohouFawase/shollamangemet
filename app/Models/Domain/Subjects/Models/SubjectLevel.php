<?php

namespace App\Models\Domain\Subjects\Models;

use App\Models\Domain\Schools\Models\SchoolLevel;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SubjectLevel extends Model
{
    use HasUuids;

    protected $fillable = ['school_id', 'subject_id', 'school_level_id', 'coefficient', 'maximum_score', 'is_required'];

    protected function casts(): array
    {
        return ['coefficient' => 'decimal:2', 'maximum_score' => 'decimal:2', 'is_required' => 'boolean'];
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function schoolLevel(): BelongsTo
    {
        return $this->belongsTo(SchoolLevel::class);
    }
}
