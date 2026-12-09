<?php

namespace App\Models\Domain\Grades\Models;

use App\Models\Domain\Enrollments\Models\Enrollment;
use Database\Factories\Domain\Grades\Models\BulletinFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Bulletin extends Model
{
    /** @use HasFactory<BulletinFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'enrollment_id', 'file_path', 'published_at'];

    public function enrollment(): BelongsTo
    {
        return $this->belongsTo(Enrollment::class);
    }
}
