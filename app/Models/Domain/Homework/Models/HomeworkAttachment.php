<?php

namespace App\Models\Domain\Homework\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HomeworkAttachment extends Model
{
    use HasUuids;

    protected $fillable = ['homework_id', 'uploaded_by_user_id', 'original_name', 'file_path', 'mime_type', 'file_size'];

    public function homework(): BelongsTo
    {
        return $this->belongsTo(Homework::class);
    }
}
