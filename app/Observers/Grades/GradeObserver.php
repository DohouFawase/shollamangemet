<?php

namespace App\Observers\Grades;

use App\Jobs\Grades\RecalculateClassGradeResults;
use App\Models\Domain\Grades\Models\Grade;

class GradeObserver
{
    public function saved(Grade $grade): void
    {
        $this->dispatchFor($grade);
    }

    public function deleted(Grade $grade): void
    {
        $this->dispatchFor($grade);
    }

    private function dispatchFor(Grade $grade): void
    {
        $evaluation = $grade->evaluation()->first();
        if ($evaluation?->school_id && $evaluation->school_class_id && $evaluation->academic_period_id) {
            RecalculateClassGradeResults::dispatch(
                $evaluation->school_id,
                $evaluation->school_class_id,
                $evaluation->academic_period_id,
            )->afterCommit();
        }
    }
}
