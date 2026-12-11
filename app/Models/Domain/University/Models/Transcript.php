<?php

namespace App\Models\Domain\University\Models;

class Transcript extends UniversityRecord
{
    protected $table = 'transcripts';

    protected function casts(): array
    {
        return ['snapshot' => 'array', 'issued_at' => 'datetime'];
    }
}
