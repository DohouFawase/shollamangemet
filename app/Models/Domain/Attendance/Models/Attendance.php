<?php

namespace App\Models\Domain\Attendance\Models;

use App\Models\Domain\Documents\Models\Document;
use App\Models\Domain\Enrollments\Models\Enrollment;
use Database\Factories\Domain\Attendance\Models\AttendanceFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Attendance extends Model
{
    /** @use HasFactory<AttendanceFactory> */
    use HasFactory, HasUuids;

    protected $fillable = [
        'school_id', 'enrollment_id', 'attendance_date', 'status', 'occurred_at', 'note', 'late_minutes',
        'early_departure_at', 'absence_reason', 'justification_document_id', 'justification_status',
        'justification_review_note', 'marked_by_user_id', 'justification_reviewed_by_user_id', 'justification_reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'attendance_date' => 'date', 'occurred_at' => 'datetime', 'early_departure_at' => 'datetime',
            'justification_reviewed_at' => 'datetime',
        ];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function justificationDocument(): BelongsTo
    {
        return $this->belongsTo(Document::class, 'justification_document_id');
    }
}
