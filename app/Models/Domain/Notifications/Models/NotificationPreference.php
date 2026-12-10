<?php

namespace App\Models\Domain\Notifications\Models;

use App\Models\Domain\Schools\Models\School;
use App\Models\User;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NotificationPreference extends Model
{
    /** @use HasFactory<\Database\Factories\Domain\Notifications\Models\NotificationPreferenceFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'user_id', 'notification_type', 'channels'];

    protected function casts(): array
    {
        return ['channels' => 'array'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
