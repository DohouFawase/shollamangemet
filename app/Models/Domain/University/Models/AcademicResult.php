<?php

namespace App\Models\Domain\University\Models;

class AcademicResult extends UniversityRecord
{
    protected $table = 'academic_results';

    protected function casts(): array
    {
        return ['score' => 'decimal:3', 'maximum_score' => 'decimal:3', 'validated_at' => 'datetime'];
    }
}
