<?php

namespace App\Console\Commands;

use App\Application\Services\Grades\GradeCalculationService;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Schools\Models\School;
use Illuminate\Console\Command;

class RecalculateGradeResultsCommand extends Command
{
    protected $signature = 'grades:recalculate
        {school : UUID de l’établissement}
        {academicYear : UUID de l’année scolaire}
        {--class= : UUID de la classe à recalculer}
        {--period= : UUID de la période à recalculer}';

    protected $description = 'Reconstruit les moyennes et classements des classes d’une année scolaire.';

    public function handle(GradeCalculationService $calculator): int
    {
        $school = School::query()->find($this->argument('school'));
        if ($school === null) {
            $this->error('Établissement introuvable.');

            return self::FAILURE;
        }
        $year = AcademicYear::query()->where('school_id', $school->getKey())->find($this->argument('academicYear'));
        if ($year === null) {
            $this->error('Année scolaire introuvable pour cet établissement.');

            return self::FAILURE;
        }
        $periods = $year->periods()->where('school_id', $school->getKey())
            ->when($this->option('period'), fn ($query) => $query->whereKey($this->option('period')))->get();
        if ($periods->isEmpty()) {
            $this->error('Aucune période correspondante.');

            return self::FAILURE;
        }
        $classes = SchoolClass::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->when($this->option('class'), fn ($query) => $query->whereKey($this->option('class')))->get();
        if ($classes->isEmpty()) {
            $this->error('Aucune classe correspondante.');

            return self::FAILURE;
        }

        foreach ($classes as $schoolClass) {
            foreach ($periods as $period) {
                $calculator->recalculateClassPeriod($school->getKey(), $schoolClass->getKey(), $period->getKey());
                $this->line("{$schoolClass->name} — {$period->name} recalculé.");
            }
        }

        return self::SUCCESS;
    }
}
