<?php

namespace App\Observers\Grades;

use App\Jobs\Grades\RecalculateClassGradeResults;
use App\Models\Domain\Grades\Models\Evaluation;

class EvaluationObserver
{
    public function saved(Evaluation $evaluation): void
    {
        $this->dispatchFor($evaluation);
    }

    public function deleted(Evaluation $evaluation): void
    {
        $this->dispatchFor($evaluation);
    }

    private function dispatchFor(Evaluation $evaluation): void
    {
        if ($evaluation->school_id && $evaluation->school_class_id && $evaluation->academic_period_id) {
            RecalculateClassGradeResults::dispatch(
                $evaluation->school_id,
                $evaluation->school_class_id,
                $evaluation->academic_period_id,
            )->afterCommit();
        }
    }
}
