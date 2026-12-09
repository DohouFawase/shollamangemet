<?php

namespace App\Models\Domain\Timetables\Models;

use App\Models\Domain\Classes\Models\SchoolClass;
use Database\Factories\Domain\Timetables\Models\TimetableFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Timetable extends Model
{
    /** @use HasFactory<TimetableFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'school_class_id', 'name', 'status'];

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function slots(): HasMany
    {
        return $this->hasMany(TimetableSlot::class);
    }
}
