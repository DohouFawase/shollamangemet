<?php

namespace App\Models\Domain\Homework\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Database\Factories\Domain\Homework\Models\HomeworkSubmissionFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeworkSubmission extends Model
{
    /** @use HasFactory<HomeworkSubmissionFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['homework_id', 'enrollment_id', 'body', 'file_path', 'status', 'submitted_at'];

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
