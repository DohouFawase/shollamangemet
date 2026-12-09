<?php

namespace App\Models\Domain\Subjects\Models;

use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Schools\Models\SchoolMembership;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ClassSubject extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'school_class_id', 'subject_id', 'teacher_membership_id', 'coefficient', 'maximum_score',
        'is_required', 'status',
    ];

    protected function casts(): array
    {
        return [
            'coefficient' => 'decimal:2',
            'maximum_score' => 'decimal:2',
            'is_required' => 'boolean',
        ];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacherMembership(): BelongsTo
    {
        return $this->belongsTo(SchoolMembership::class, 'teacher_membership_id');
    }
}
