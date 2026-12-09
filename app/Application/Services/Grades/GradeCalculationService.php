<?php

namespace App\Application\Services\Grades;

use App\Domain\Grades\Services\GradeCalculationEngine;
use App\Domain\Grades\Services\RankingService;
use App\Models\Domain\Academics\Models\AcademicPeriod;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Grades\Models\Evaluation;
use App\Models\Domain\Grades\Models\Grade;
use App\Models\Domain\Grades\Models\GradeEnrollmentSummary;
use App\Models\Domain\Grades\Models\GradeSubjectAverage;
use App\Models\Domain\Grades\Models\SchoolGradeSetting;
use App\Models\Domain\Subjects\Models\ClassSubject;
use Illuminate\Support\Facades\DB;

class GradeCalculationService
{
    public function __construct(
        private readonly GradeCalculationEngine $engine,
        private readonly RankingService $ranking,
    ) {}

    public function recalculateClassPeriod(string $schoolId, string $classId, string $periodId): void
    {
        $schoolClass = SchoolClass::query()->where('school_id', $schoolId)->with('academicYear')->findOrFail($classId);
        $period = AcademicPeriod::query()->where('school_id', $schoolId)
            ->where('academic_year_id', $schoolClass->academic_year_id)->findOrFail($periodId);
        DB::transaction(function () use ($schoolId, $schoolClass, $period): void {
            $periodScope = $this->calculatePeriod($schoolId, $schoolClass, $period);
            $this->calculateAnnual($schoolId, $schoolClass, $periodScope['enrollments'], $periodScope['subjects']);
        });
    }

    /** @return array<string, mixed> */
    private function calculatePeriod(string $schoolId, SchoolClass $schoolClass, AcademicPeriod $period): array
    {
        $year = $schoolClass->academicYear;
        $enrollments = Enrollment::query()->where('school_id', $schoolId)->where('academic_year_id', $year->getKey())
            ->where('school_class_id', $schoolClass->getKey())->whereIn('status', ['active', 'completed'])
            ->with('student')->get();
        $subjects = ClassSubject::query()->where('school_id', $schoolId)->where('school_class_id', $schoolClass->getKey())
            ->where('status', 'active')->with(['subject.levelSettings', 'teacherMembership'])->get();
        $settings = SchoolGradeSetting::query()->firstOrCreate(['school_id' => $schoolId]);
        $rules = array_replace_recursive($settings->grading_rules ?? [], $year->grading_rules ?? []);
        $rounding = array_replace_recursive($settings->rounding_rules ?? [], $year->rounding_rules ?? []);
        $scopeKey = 'period:'.$period->getKey();
        $evaluations = Evaluation::query()->where('school_id', $schoolId)->where('school_class_id', $schoolClass->getKey())
            ->where('academic_year_id', $year->getKey())->where('academic_period_id', $period->getKey())
            ->whereIn('status', ['published', 'closed'])->get()->keyBy('id');
        $grades = Grade::query()->where('school_id', $schoolId)->whereIn('enrollment_id', $enrollments->modelKeys())
            ->whereIn('evaluation_id', $evaluations->keys())->where('status', 'validated')->get()
            ->groupBy(fn (Grade $grade): string => $grade->enrollment_id.'|'.$evaluations->get($grade->evaluation_id)?->subject_id);
        $savedSubjectRows = [];

        foreach ($subjects as $classSubject) {
            $subjectRules = $rules['subject_rules'][$classSubject->subject_id] ?? $rules['subject_rules'][$classSubject->getKey()] ?? [];
            $coefficient = $this->subjectCoefficient($classSubject, $schoolClass);
            foreach ($enrollments as $enrollment) {
                $key = $enrollment->getKey().'|'.$classSubject->subject_id;
                $gradeRows = ($grades->get($key) ?? collect())->map(function (Grade $grade) use ($evaluations): array {
                    $evaluation = $evaluations->get($grade->evaluation_id);

                    return [
                        'score' => $grade->score, 'maximum_score' => $grade->maximum_score ?: $evaluation?->maximum_score,
                        'coefficient' => $evaluation?->coefficient ?? 1, 'type' => $evaluation?->type,
                        'sequence_number' => $evaluation?->sequence_number, 'mark_status' => $grade->mark_status,
                    ];
                })->all();
                $average = $this->engine->subjectAverage($gradeRows, $subjectRules !== [] ? $subjectRules : $rules, $rounding);
                $row = GradeSubjectAverage::query()->updateOrCreate(
                    ['enrollment_id' => $enrollment->getKey(), 'subject_id' => $classSubject->subject_id, 'scope_key' => $scopeKey],
                    [
                        'school_id' => $schoolId, 'school_class_id' => $schoolClass->getKey(), 'academic_year_id' => $year->getKey(),
                        'academic_period_id' => $period->getKey(), 'average' => $average,
                        'weighted_points' => $average === null ? null : $average * $coefficient,
                        'subject_coefficient' => $coefficient, 'evaluated_count' => count(array_filter($gradeRows, fn (array $grade): bool => $grade['mark_status'] === 'graded' && $grade['score'] !== null)),
                        'calculated_at' => now(),
                    ],
                );
                $savedSubjectRows[] = $row;
            }
        }

        $this->assignSubjectRanks($savedSubjectRows, $settings->ranking_rules ?? []);
        $generalRows = [];
        foreach ($enrollments as $enrollment) {
            $studentSubjects = collect($savedSubjectRows)->where('enrollment_id', $enrollment->getKey());
            $components = $studentSubjects->map(fn (GradeSubjectAverage $average): array => [
                'average' => $average->average, 'coefficient' => $average->subject_coefficient,
            ])->all();
            $average = $this->engine->generalAverage($components, $rules, $rounding);
            $points = 0.0;
            $coefficientTotal = 0.0;
            foreach ($components as $component) {
                if ($component['average'] === null && ($rules['missing_subject_policy'] ?? 'exclude') !== 'zero') {
                    continue;
                }
                $points += (float) ($component['average'] ?? 0) * (float) $component['coefficient'];
                $coefficientTotal += (float) $component['coefficient'];
            }
            $generalRows[] = GradeEnrollmentSummary::query()->updateOrCreate(
                ['enrollment_id' => $enrollment->getKey(), 'scope_key' => $scopeKey],
                [
                    'school_id' => $schoolId, 'school_class_id' => $schoolClass->getKey(), 'academic_year_id' => $year->getKey(),
                    'academic_period_id' => $period->getKey(), 'average' => $average,
                    'total_points' => $coefficientTotal === 0.0 ? null : $points,
                    'coefficient_total' => $coefficientTotal === 0.0 ? null : $coefficientTotal,
                    'evaluated_subject_count' => $studentSubjects->whereNotNull('average')->count(), 'calculated_at' => now(),
                ],
            );
        }
        $this->assignGeneralRanks($generalRows, $settings->ranking_rules ?? []);

        return ['enrollments' => $enrollments, 'subjects' => $subjects];
    }

    /** @param \Illuminate\Support\Collection<int, Enrollment> $enrollments @param \Illuminate\Support\Collection<int, ClassSubject> $subjects */
    private function calculateAnnual(string $schoolId, SchoolClass $schoolClass, $enrollments, $subjects): void
    {
        $year = $schoolClass->academicYear;
        $periods = $year->periods()->where('school_id', $schoolId)->orderBy('starts_on')->get();
        $settings = SchoolGradeSetting::query()->firstOrCreate(['school_id' => $schoolId]);
        $rules = array_replace_recursive($settings->grading_rules ?? [], $year->grading_rules ?? []);
        $rounding = array_replace_recursive($settings->rounding_rules ?? [], $year->rounding_rules ?? []);
        $periodRows = GradeSubjectAverage::query()->where('school_id', $schoolId)
            ->where('school_class_id', $schoolClass->getKey())->where('academic_year_id', $year->getKey())
            ->whereIn('academic_period_id', $periods->modelKeys())->get()->groupBy(fn (GradeSubjectAverage $row): string => $row->enrollment_id.'|'.$row->subject_id);
        $annualScope = 'annual';
        $savedSubjectRows = [];
        foreach ($subjects as $classSubject) {
            $coefficient = $this->subjectCoefficient($classSubject, $schoolClass);
            foreach ($enrollments as $enrollment) {
                $periodAverages = $periodRows->get($enrollment->getKey().'|'.$classSubject->subject_id, collect())->keyBy('academic_period_id');
                $inputs = $periods->map(function (AcademicPeriod $period) use ($periodAverages, $rules): array {
                    $configuredWeight = $rules['annual_period_weights'][$period->getKey()] ?? $period->annual_weight;

                    return ['average' => $periodAverages->get($period->getKey())?->average, 'weight' => $configuredWeight];
                })->all();
                $average = $this->engine->annualAverage($inputs, $rules, $rounding);
                $row = GradeSubjectAverage::query()->updateOrCreate(
                    ['enrollment_id' => $enrollment->getKey(), 'subject_id' => $classSubject->subject_id, 'scope_key' => $annualScope],
                    [
                        'school_id' => $schoolId, 'school_class_id' => $schoolClass->getKey(), 'academic_year_id' => $year->getKey(),
                        'academic_period_id' => null, 'average' => $average, 'weighted_points' => $average === null ? null : $average * $coefficient,
                        'subject_coefficient' => $coefficient, 'evaluated_count' => $periodAverages->whereNotNull('average')->count(), 'calculated_at' => now(),
                    ],
                );
                $savedSubjectRows[] = $row;
            }
        }
        $this->assignSubjectRanks($savedSubjectRows, $settings->ranking_rules ?? []);

        $summaries = [];
        foreach ($enrollments as $enrollment) {
            $studentSubjects = collect($savedSubjectRows)->where('enrollment_id', $enrollment->getKey());
            $components = $studentSubjects->map(fn (GradeSubjectAverage $average): array => [
                'average' => $average->average, 'coefficient' => $average->subject_coefficient,
            ])->all();
            $average = $this->engine->generalAverage($components, $rules, $rounding);
            $points = 0.0;
            $coefficientTotal = 0.0;
            foreach ($components as $component) {
                if ($component['average'] === null && ($rules['missing_subject_policy'] ?? 'exclude') !== 'zero') {
                    continue;
                }
                $points += (float) ($component['average'] ?? 0) * (float) $component['coefficient'];
                $coefficientTotal += (float) $component['coefficient'];
            }
            $summaries[] = GradeEnrollmentSummary::query()->updateOrCreate(
                ['enrollment_id' => $enrollment->getKey(), 'scope_key' => $annualScope],
                [
                    'school_id' => $schoolId, 'school_class_id' => $schoolClass->getKey(), 'academic_year_id' => $year->getKey(),
                    'academic_period_id' => null, 'average' => $average,
                    'total_points' => $coefficientTotal === 0.0 ? null : $points,
                    'coefficient_total' => $coefficientTotal === 0.0 ? null : $coefficientTotal,
                    'evaluated_subject_count' => $studentSubjects->whereNotNull('average')->count(), 'calculated_at' => now(),
                ],
            );
        }
        $this->assignGeneralRanks($summaries, $settings->ranking_rules ?? []);
    }

    private function subjectCoefficient(ClassSubject $classSubject, SchoolClass $schoolClass): float
    {
        if ($classSubject->coefficient !== null) {
            return (float) $classSubject->coefficient;
        }
        $levelCoefficient = $classSubject->subject?->levelSettings
            ->firstWhere('school_level_id', $schoolClass->school_level_id)?->coefficient;

        return (float) ($levelCoefficient ?? 1);
    }

    /** @param array<int, GradeSubjectAverage> $rows */
    private function assignSubjectRanks(array $rows, array $rankingRules): void
    {
        $groups = collect($rows)->groupBy(fn (GradeSubjectAverage $row): string => $row->scope_key.'|'.$row->subject_id);
        foreach ($groups as $group) {
            $rankMap = $this->ranking->ranks($group->map(fn (GradeSubjectAverage $row): array => [
                'id' => $row->enrollment_id, 'average' => $row->average === null ? null : (float) $row->average,
            ])->all(), $rankingRules);
            foreach ($group as $row) {
                $row->update(['rank' => $rankMap[$row->enrollment_id] ?? null]);
            }
        }
    }

    /** @param array<int, GradeEnrollmentSummary> $rows */
    private function assignGeneralRanks(array $rows, array $rankingRules): void
    {
        $groups = collect($rows)->groupBy('scope_key');
        foreach ($groups as $group) {
            $rankMap = $this->ranking->ranks($group->map(fn (GradeEnrollmentSummary $row): array => [
                'id' => $row->enrollment_id, 'average' => $row->average === null ? null : (float) $row->average,
            ])->all(), $rankingRules);
            foreach ($group as $row) {
                $row->update(['rank' => $rankMap[$row->enrollment_id] ?? null]);
            }
        }
    }
}
