<?php

namespace App\Models\Domain\University\Models;

class AcademicRuleSet extends UniversityRecord
{
    protected $table = 'academic_rule_sets';

    protected function casts(): array
    {
        return ['rules' => 'array', 'effective_from' => 'date', 'effective_until' => 'date', 'approved_at' => 'datetime'];
    }
}
