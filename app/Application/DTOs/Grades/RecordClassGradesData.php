<?php

namespace App\Application\DTOs\Grades;

final readonly class RecordClassGradesData
{
    /** @param array<int, array<string, mixed>> $grades */
    public function __construct(
        public array $grades,
        public string $schoolId,
        public string $evaluationId,
        public string $userId,
        public ?string $reason = null,
    ) {}
}
