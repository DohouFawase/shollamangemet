<?php

namespace App\Models\Domain\Finance\Models;

use App\Models\Domain\Schools\Models\School;
use Database\Factories\Domain\Finance\Models\PaymentFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payment extends Model
{
    /** @use HasFactory<PaymentFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'reference', 'amount', 'currency', 'status', 'method', 'receipt_number', 'paid_at', 'recorded_by_user_id', 'cancelled_by_user_id', 'cancelled_at', 'cancellation_reason'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'paid_at' => 'datetime', 'cancelled_at' => 'datetime'];
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function auditEvents(): HasMany
    {
        return $this->hasMany(PaymentAuditEvent::class);
    }
}
