<?php

namespace App\Models\Domain\Finance\Models;

use App\Models\Domain\Schools\Models\School;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FeeCategory extends Model
{
    use HasUuids;

    protected $fillable = ['school_id', 'name', 'description'];

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function fees(): HasMany
    {
        return $this->hasMany(Fee::class);
    }
}
