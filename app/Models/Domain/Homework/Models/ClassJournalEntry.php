<?php

namespace App\Models\Domain\Homework\Models;

use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Subjects\Models\Subject;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassJournalEntry extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'school_class_id', 'subject_id', 'created_by_user_id', 'studied_on', 'lesson',
        'observations', 'published_at', 'archived_at',
    ];

    protected function casts(): array
    {
        return ['studied_on' => 'date', 'published_at' => 'datetime', 'archived_at' => 'datetime'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
