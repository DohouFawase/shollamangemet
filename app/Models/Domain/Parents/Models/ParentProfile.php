<?php

namespace App\Models\Domain\Parents\Models;

use App\Models\User;
use Database\Factories\Domain\Parents\Models\ParentProfileFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ParentProfile extends Model
{
    /** @use HasFactory<ParentProfileFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['user_id', 'status', 'phone', 'address', 'profession', 'portal_enabled'];

    protected function casts(): array
    {
        return ['portal_enabled' => 'boolean'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function studentLinks(): HasMany
    {
        return $this->hasMany(ParentStudent::class);
    }
}
