<?php

namespace App\Models\Domain\Finance\Models;

use Database\Factories\Domain\Finance\Models\FeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    /** @use HasFactory<FeeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'name', 'amount', 'currency', 'due_at'];

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }
}
