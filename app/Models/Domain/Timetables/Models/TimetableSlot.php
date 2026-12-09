<?php

namespace App\Models\Domain\Timetables\Models;

use App\Models\Domain\Subjects\Models\Subject;
use Database\Factories\Domain\Timetables\Models\TimetableSlotFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TimetableSlot extends Model
{
    /** @use HasFactory<TimetableSlotFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['timetable_id', 'subject_id', 'day_of_week', 'starts_at', 'ends_at', 'room'];

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function timetable(): BelongsTo
    {
        return $this->belongsTo(Timetable::class);
    }
}
