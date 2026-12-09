<?php

namespace App\Jobs\Grades;

use App\Application\Services\Grades\GradeCalculationService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

class RecalculateClassGradeResults implements ShouldQueue, ShouldBeUniqueUntilProcessing
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $uniqueFor = 300;

    public bool $afterCommit = true;

    public function __construct(
        public readonly string $schoolId,
        public readonly string $classId,
        public readonly string $periodId,
    ) {}

    public function uniqueId(): string
    {
        return $this->schoolId.':'.$this->classId.':'.$this->periodId;
    }

    public function handle(GradeCalculationService $calculator): void
    {
        $calculator->recalculateClassPeriod($this->schoolId, $this->classId, $this->periodId);
    }
}
