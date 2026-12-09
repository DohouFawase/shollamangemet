<?php

namespace App\Models\Domain\Teachers\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class TeacherAvailability extends Model
{
    use HasUuids;

    protected $fillable = ['school_id', 'school_membership_id', 'day_of_week', 'starts_at', 'ends_at', 'is_available', 'note'];

    protected function casts(): array
    {
        return ['day_of_week' => 'integer', 'is_available' => 'boolean'];
    }
}
