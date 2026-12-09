<?php

namespace App\Models\Domain\Finance\Models;

use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Schools\Models\School;
use Database\Factories\Domain\Finance\Models\FeeFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Fee extends Model
{
    /** @use HasFactory<FeeFactory> */
    use HasFactory, HasUuids;

    protected $fillable = ['school_id', 'academic_year_id', 'school_class_id', 'name', 'type', 'amount', 'currency', 'due_at', 'is_active'];

    protected function casts(): array
    {
        return ['amount' => 'integer', 'due_at' => 'date', 'is_active' => 'boolean'];
    }

    public function school(): BelongsTo
    {
        return $this->belongsTo(School::class);
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(PaymentAllocation::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(FeeCategory::class, 'fee_category_id');
    }
}
