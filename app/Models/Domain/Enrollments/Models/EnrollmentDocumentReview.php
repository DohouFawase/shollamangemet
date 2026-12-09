<?php

namespace App\Models\Domain\Enrollments\Models;

use App\Models\Domain\Documents\Models\Document;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EnrollmentDocumentReview extends Model
{
    use HasUuids;

    protected $fillable = [
        'school_id', 'enrollment_id', 'document_id', 'is_verified', 'review_note', 'reviewed_by_user_id', 'reviewed_at',
    ];

    protected function casts(): array
    {
        return ['is_verified' => 'boolean', 'reviewed_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }
}
