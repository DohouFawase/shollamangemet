<?php

namespace App\Models\Domain\University\Models;

class AcademicOutcome extends UniversityRecord
{
    protected $table = 'academic_outcomes';

    protected function casts(): array
    {
        return ['average' => 'decimal:3', 'calculation_snapshot' => 'array', 'credits_attempted' => 'decimal:3', 'credits_earned' => 'decimal:3'];
    }
}
