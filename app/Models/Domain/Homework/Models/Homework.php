<?php

namespace App\Models\Domain\Homework\Models;

use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Subjects\Models\Subject;
use Database\Factories\Domain\Homework\Models\HomeworkFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Homework extends Model
{
    /** @use HasFactory<HomeworkFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_id', 'school_class_id', 'subject_id', 'title', 'instructions', 'due_at', 'allow_submissions',
        'status', 'created_by_user_id', 'published_at', 'archived_at',
    ];

    protected function casts(): array
    {
        return ['due_at' => 'datetime', 'published_at' => 'datetime', 'archived_at' => 'datetime', 'allow_submissions' => 'boolean'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(HomeworkSubmission::class);
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(HomeworkAttachment::class);
    }
}
