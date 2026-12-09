<?php

namespace App\Models\Domain\Attendance\Models;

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

    protected $fillable = ['school_id', 'enrollment_id', 'status', 'occurred_at', 'note'];

    protected function casts(): array
    {
        return ['occurred_at' => 'datetime'];
    }

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
