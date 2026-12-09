<?php

namespace App\Models\Domain\Documents\Models;

use App\Models\Domain\Students\Models\Student;
use Database\Factories\Domain\Documents\Models\DocumentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    /** @use HasFactory<DocumentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'student_id', 'title', 'category', 'file_path', 'parent_accessible', 'student_accessible'];

    protected function casts(): array
    {
        return ['parent_accessible' => 'boolean', 'student_accessible' => 'boolean'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }
}
