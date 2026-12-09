<?php

namespace App\Models\Domain\Schools\Models;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;

class SchoolLevel extends Model
{
    use HasUuids;

    protected $fillable = ['school_id', 'cycle', 'name', 'code', 'position', 'is_active'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean'];
    }
}
