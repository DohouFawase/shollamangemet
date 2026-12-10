<?php

namespace App\Http\Controllers\Api\V1\Reports;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicPeriod;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Attendance\Models\Attendance;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Grades\Models\GradeEnrollmentSummary;
use App\Models\Domain\Grades\Models\GradeSubjectAverage;
use App\Models\Domain\Grades\Models\SchoolGradeSetting;
use App\Models\Domain\Reports\Models\ReportExport;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Reports\ArrayReportExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class SchoolReportController extends Controller
{
    public function administrative(Request $request, School $school): JsonResponse
    {
        $filters = $this->validateYearFilters($request, $school, true);
        $year = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($filters['academic_year_id']);
        $this->assertFiltersMatchYear($school, $year, $filters);
        $enrollments = Enrollment::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->whereIn('status', ['active', 'completed'])
            ->when(isset($filters['class_id']), fn ($query) => $query->where('school_class_id', $filters['class_id']));
        $classCounts = (clone $enrollments)->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
            ->leftJoin('school_levels', 'school_levels.id', '=', 'school_classes.school_level_id')
            ->select('school_classes.id as class_id', 'school_classes.name as class_name', 'school_levels.cycle', 'school_levels.name as level_name', DB::raw('COUNT(DISTINCT enrollments.student_id) as student_count'))
            ->groupBy('school_classes.id', 'school_classes.name', 'school_levels.cycle', 'school_levels.name')->orderBy('school_classes.name')->get();
        $byCycle = $classCounts->groupBy(fn ($row) => $row->cycle ?: ($row->level_name ?: 'Non défini'))
            ->map(fn ($classes) => $classes->sum('student_count'));
        $studentCount = (clone $enrollments)->distinct('student_id')->count('student_id');
        $priorStudents = Enrollment::query()->where('school_id', $school->getKey())
            ->where('academic_year_id', '<>', $year->getKey())->whereIn('status', ['active', 'completed'])
            ->whereIn('student_id', (clone $enrollments)->select('student_id'));
        $returningCount = (clone $priorStudents)->distinct('student_id')->count('student_id');

        return response()->json([
            'academic_year' => ['id' => $year->getKey(), 'name' => $year->name],
            'total_students' => $studentCount,
            'new_enrollments' => max(0, $studentCount - $returningCount),
            'reenrollments' => $returningCount,
            'by_class' => $classCounts->map(fn ($row) => ['class_id' => $row->class_id, 'class_name' => $row->class_name, 'student_count' => (int) $row->student_count]),
            'by_cycle' => $byCycle,
        ]);
    }

    public function academic(Request $request, School $school): JsonResponse
    {
        $filters = $this->validateYearFilters($request, $school, true);
        $year = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($filters['academic_year_id']);
        $this->assertFiltersMatchYear($school, $year, $filters);
        $periodId = $filters['period_id'] ?? null;
        $scope = $periodId ? 'period:'.$periodId : 'annual';
        $summaries = GradeEnrollmentSummary::query()->where('school_id', $school->getKey())
            ->where('academic_year_id', $year->getKey())->where('scope_key', $scope)
            ->when(isset($filters['class_id']), fn ($query) => $query->where('school_class_id', $filters['class_id']))
            ->with(['enrollment.student', 'enrollment.schoolClass'])->get();
        $gradeSettings = SchoolGradeSetting::query()->where('school_id', $school->getKey())->first();
        $passAverage = (float) data_get($year->grading_rules, 'pass_average', data_get($gradeSettings?->grading_rules, 'pass_average', 10));
        $averages = $summaries->whereNotNull('average');
        $subjectAverages = GradeSubjectAverage::query()->where('school_id', $school->getKey())
            ->where('academic_year_id', $year->getKey())->where('scope_key', $scope)
            ->when(isset($filters['class_id']), fn ($query) => $query->where('school_class_id', $filters['class_id']))
            ->join('subjects', 'subjects.id', '=', 'grade_subject_averages.subject_id')
            ->select('subjects.id as subject_id', 'subjects.name as subject_name', DB::raw('AVG(grade_subject_averages.average) as average'), DB::raw('COUNT(*) as student_count'))
            ->groupBy('subjects.id', 'subjects.name')->orderBy('subjects.name')->get();
        $classAverages = $summaries->groupBy('school_class_id')->map(function ($classSummaries): array {
            $graded = $classSummaries->whereNotNull('average');

            return [
                'class_id' => $classSummaries->first()->school_class_id,
                'class_name' => $classSummaries->first()->enrollment?->schoolClass?->name,
                'student_count' => $classSummaries->count(),
                'class_average' => $graded->isEmpty() ? null : round($graded->avg(fn ($summary) => (float) $summary->average), 2),
                'success_rate' => $graded->isEmpty() ? null : round($graded->filter(fn ($summary) => (float) $summary->average >= $passAverage)->count() / $graded->count() * 100, 2),
            ];
        })->values();
        $periodResults = $periodId ? collect() : $this->periodResults($school, $year, $filters['class_id'] ?? null, $passAverage);
        $progressions = $periodId ? $this->progressions($school, $year, $periodId, $filters['class_id'] ?? null) : collect();

        return response()->json([
            'scope' => $scope,
            'pass_average' => $passAverage,
            'class_average' => $averages->isEmpty() ? null : round($averages->avg(fn ($summary) => (float) $summary->average), 2),
            'success_rate' => $averages->isEmpty() ? null : round($averages->filter(fn ($summary) => (float) $summary->average >= $passAverage)->count() / $averages->count() * 100, 2),
            'by_class' => $classAverages,
            'by_subject' => $subjectAverages,
            'students_at_risk' => $averages->filter(fn ($summary) => (float) $summary->average < $passAverage)->map(fn ($summary) => [
                'enrollment_id' => $summary->enrollment_id,
                'student_name' => trim(($summary->enrollment?->student?->first_name ?? '').' '.($summary->enrollment?->student?->last_name ?? '')),
                'class_name' => $summary->enrollment?->schoolClass?->name,
                'average' => $summary->average,
            ])->values(),
            'best_progressions' => $progressions,
            'results_by_period' => $periodResults,
        ]);
    }

    public function financial(Request $request, School $school): JsonResponse
    {
        $filters = $this->validateYearFilters($request, $school, false);
        $enrollments = DB::table('enrollments as e')->where('e.school_id', $school->getKey())
            ->whereIn('e.status', ['active', 'completed'])
            ->when(isset($filters['academic_year_id']), fn ($query) => $query->where('e.academic_year_id', $filters['academic_year_id']))
            ->when(isset($filters['class_id']), fn ($query) => $query->where('e.school_class_id', $filters['class_id']));
        $expectedByClass = (clone $enrollments)->join('fees as f', function ($join): void {
            $join->on('f.school_id', '=', 'e.school_id')->where('f.is_active', true)
                ->where(fn ($query) => $query->whereNull('f.school_class_id')->orWhereColumn('f.school_class_id', 'e.school_class_id'))
                ->where(fn ($query) => $query->whereNull('f.academic_year_id')->orWhereColumn('f.academic_year_id', 'e.academic_year_id'));
        })->join('school_classes as c', 'c.id', '=', 'e.school_class_id')
            ->select('c.id as class_id', 'c.name as class_name', DB::raw('SUM(f.amount) as expected_amount'))
            ->groupBy('c.id', 'c.name')->get()->keyBy('class_id');
        $receivedByClass = DB::table('payment_allocations as pa')->join('payments as p', 'p.id', '=', 'pa.payment_id')
            ->join('enrollments as e', 'e.id', '=', 'pa.enrollment_id')->join('school_classes as c', 'c.id', '=', 'e.school_class_id')
            ->where('p.school_id', $school->getKey())->where('p.status', 'validated')
            ->when(isset($filters['academic_year_id']), fn ($query) => $query->where('e.academic_year_id', $filters['academic_year_id']))
            ->when(isset($filters['class_id']), fn ($query) => $query->where('e.school_class_id', $filters['class_id']))
            ->select('c.id as class_id', DB::raw('SUM(pa.amount) as received_amount'))->groupBy('c.id')->get()->keyBy('class_id');
        $byClass = $expectedByClass->map(function ($row, string $classId) use ($receivedByClass): array {
            $received = (int) ($receivedByClass[$classId]->received_amount ?? 0);
            $expected = (int) $row->expected_amount;

            return ['class_id' => $classId, 'class_name' => $row->class_name, 'expected' => $expected, 'received' => $received, 'unpaid' => max(0, $expected - $received)];
        })->values();

        return response()->json([
            'academic_year_id' => $filters['academic_year_id'] ?? null,
            'currency' => 'XOF',
            'expected_total' => $byClass->sum('expected'),
            'received_total' => $byClass->sum('received'),
            'unpaid_total' => $byClass->sum('unpaid'),
            'by_class' => $byClass,
            'payments_by_month' => $this->paymentsByMonth($school, $filters),
        ]);
    }

    public function attendance(Request $request, School $school): JsonResponse
    {
        $filters = $this->validateAttendanceFilters($request, $school, false);
        $query = Attendance::query()->where('school_id', $school->getKey())
            ->when(isset($filters['date_from']), fn ($builder) => $builder->whereDate('attendance_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($builder) => $builder->whereDate('attendance_date', '<=', $filters['date_to']))
            ->when(isset($filters['class_id']), fn ($builder) => $builder->whereHas('enrollment', fn ($enrollments) => $enrollments->where('school_class_id', $filters['class_id'])))
            ->when(isset($filters['academic_year_id']), fn ($builder) => $builder->whereHas('enrollment', fn ($enrollments) => $enrollments->where('academic_year_id', $filters['academic_year_id'])));
        $statusCounts = (clone $query)->select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status');
        $total = (int) $statusCounts->sum();
        $attended = (int) ($statusCounts['present'] ?? 0) + (int) ($statusCounts['late'] ?? 0);
        $byClass = (clone $query)->join('enrollments', 'enrollments.id', '=', 'attendances.enrollment_id')
            ->join('school_classes', 'school_classes.id', '=', 'enrollments.school_class_id')
            ->select('school_classes.id as class_id', 'school_classes.name as class_name', DB::raw('COUNT(*) as total_records'),
                DB::raw("SUM(CASE WHEN attendances.status = 'absent' THEN 1 ELSE 0 END) as absences"),
                DB::raw("SUM(CASE WHEN attendances.status = 'late' THEN 1 ELSE 0 END) as late"),
                DB::raw("SUM(CASE WHEN attendances.status IN ('present', 'late') THEN 1 ELSE 0 END) as attended"))
            ->groupBy('school_classes.id', 'school_classes.name')->orderBy('school_classes.name')->get();

        return response()->json([
            'period' => ['from' => $filters['date_from'] ?? null, 'to' => $filters['date_to'] ?? null],
            'counts' => ['absent' => (int) ($statusCounts['absent'] ?? 0), 'late' => (int) ($statusCounts['late'] ?? 0), 'present' => (int) ($statusCounts['present'] ?? 0), 'excused' => (int) ($statusCounts['excused'] ?? 0)],
            'attendance_rate' => $total === 0 ? 0 : round($attended / $total * 100, 2),
            'by_class' => $byClass->map(fn ($row) => ['class_id' => $row->class_id, 'class_name' => $row->class_name, 'absences' => (int) $row->absences, 'late' => (int) $row->late, 'attendance_rate' => (int) $row->total_records === 0 ? 0 : round((int) $row->attended / (int) $row->total_records * 100, 2)]),
        ]);
    }

    public function studentAttendance(Request $request, School $school, string $studentId): JsonResponse
    {
        $filters = $this->validateAttendanceFilters($request, $school, false);
        $student = Student::query()->whereHas('enrollments', fn ($query) => $query->where('school_id', $school->getKey()))->findOrFail($studentId);
        $records = Attendance::query()->where('school_id', $school->getKey())
            ->whereHas('enrollment', fn ($query) => $query->where('student_id', $student->getKey())
                ->when(isset($filters['academic_year_id']), fn ($enrollments) => $enrollments->where('academic_year_id', $filters['academic_year_id']))
                ->when(isset($filters['class_id']), fn ($enrollments) => $enrollments->where('school_class_id', $filters['class_id'])))
            ->when(isset($filters['date_from']), fn ($query) => $query->whereDate('attendance_date', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($query) => $query->whereDate('attendance_date', '<=', $filters['date_to']))
            ->with('enrollment.schoolClass')->orderByDesc('attendance_date')->paginate($filters['per_page'] ?? 25);

        return response()->json(['student' => ['id' => $student->getKey(), 'name' => trim($student->first_name.' '.$student->last_name)], 'history' => $records]);
    }

    public function export(Request $request, School $school, string $type): Response|BinaryFileResponse
    {
        $permission = match ($type) {
            'administrative' => 'reports.students.view',
            'academic' => 'reports.academic.view',
            'financial' => 'reports.finance.view',
            'attendance' => 'reports.attendance.view',
            default => abort(404),
        };
        abort_unless($request->user()->can($permission), 403);
        $format = $request->validate(['format' => ['required', Rule::in(['pdf', 'xlsx'])]])['format'];
        $data = match ($type) {
            'administrative' => $this->administrative($request, $school)->getData(true),
            'academic' => $this->academic($request, $school)->getData(true),
            'financial' => $this->financial($request, $school)->getData(true),
            'attendance' => $this->attendance($request, $school)->getData(true),
        };
        ReportExport::query()->create([
            'school_id' => $school->getKey(), 'user_id' => $request->user()->getKey(), 'report_type' => $type,
            'format' => $format, 'filters' => $request->except('format'), 'generated_at' => now(),
        ]);
        $filename = 'rapport-'.$type.'-'.now()->format('Ymd-His');

        if ($format === 'pdf') {
            return Pdf::loadView('reports.export', ['title' => 'Rapport '.$type, 'rows' => $this->exportRows($data)])
                ->setPaper('a4', 'landscape')->download($filename.'.pdf');
        }

        return Excel::download(new ArrayReportExport($this->exportRows($data)), $filename.'.xlsx');
    }

    /** @return array<string, mixed> */
    private function validateYearFilters(Request $request, School $school, bool $required): array
    {
        return $request->validate([
            'academic_year_id' => [$required ? 'required' : 'sometimes', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'period_id' => ['sometimes', 'uuid', Rule::exists('academic_periods', 'id')->where('school_id', $school->getKey())],
            'class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
        ]);
    }

    /** @param array<string, mixed> $filters */
    private function assertFiltersMatchYear(School $school, AcademicYear $year, array $filters): void
    {
        if (isset($filters['class_id'])) {
            abort_unless(SchoolClass::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())->whereKey($filters['class_id'])->exists(), 422, 'La classe ne fait pas partie de l’année scolaire sélectionnée.');
        }

        if (isset($filters['period_id'])) {
            abort_unless(AcademicPeriod::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())->whereKey($filters['period_id'])->exists(), 422, 'La période ne fait pas partie de l’année scolaire sélectionnée.');
        }
    }

    /** @return array<string, mixed> */
    private function validateAttendanceFilters(Request $request, School $school, bool $required): array
    {
        return $request->validate([
            'date_from' => [$required ? 'required' : 'sometimes', 'date'],
            'date_to' => [$required ? 'required' : 'sometimes', 'date', 'after_or_equal:date_from'],
            'academic_year_id' => ['sometimes', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
    }

    private function periodResults(School $school, AcademicYear $year, ?string $classId, float $passAverage): Collection
    {
        return GradeEnrollmentSummary::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->where('scope_key', 'like', 'period:%')->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->join('academic_periods', 'academic_periods.id', '=', 'grade_enrollment_summaries.academic_period_id')
            ->select('academic_periods.id as period_id', 'academic_periods.name as period_name', 'grade_enrollment_summaries.average')
            ->get()->groupBy('period_id')->map(fn ($rows) => [
                'period_id' => $rows->first()->period_id,
                'period_name' => $rows->first()->period_name,
                'class_average' => $rows->whereNotNull('average')->isEmpty() ? null : round($rows->whereNotNull('average')->avg(fn ($row) => (float) $row->average), 2),
                'success_rate' => $rows->whereNotNull('average')->isEmpty() ? null : round($rows->whereNotNull('average')->filter(fn ($row) => (float) $row->average >= $passAverage)->count() / $rows->whereNotNull('average')->count() * 100, 2),
            ])->values();
    }

    private function progressions(School $school, AcademicYear $year, string $periodId, ?string $classId): Collection
    {
        $period = AcademicPeriod::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())->findOrFail($periodId);
        $previousPeriod = AcademicPeriod::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->where('starts_on', '<', $period->starts_on)->orderByDesc('starts_on')->first();
        if ($previousPeriod === null) {
            return collect();
        }
        $current = GradeEnrollmentSummary::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->where('scope_key', 'period:'.$period->getKey())->when($classId, fn ($query) => $query->where('school_class_id', $classId))
            ->with('enrollment.student')->get()->keyBy('enrollment_id');
        $previous = GradeEnrollmentSummary::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->where('scope_key', 'period:'.$previousPeriod->getKey())->whereIn('enrollment_id', $current->keys())->get()->keyBy('enrollment_id');

        return $current->filter(fn ($summary) => $summary->average !== null && isset($previous[$summary->enrollment_id]) && $previous[$summary->enrollment_id]->average !== null)
            ->map(fn ($summary) => [
                'enrollment_id' => $summary->enrollment_id,
                'student_name' => trim(($summary->enrollment?->student?->first_name ?? '').' '.($summary->enrollment?->student?->last_name ?? '')),
                'from_average' => (float) $previous[$summary->enrollment_id]->average,
                'to_average' => (float) $summary->average,
                'progression' => round((float) $summary->average - (float) $previous[$summary->enrollment_id]->average, 2),
            ])->filter(fn ($summary) => $summary['progression'] > 0)->sortByDesc('progression')->take(10)->values();
    }

    /** @param array<string, mixed> $filters */
    private function paymentsByMonth(School $school, array $filters): Collection
    {
        return DB::table('payment_allocations as pa')->join('payments as p', 'p.id', '=', 'pa.payment_id')
            ->join('enrollments as e', 'e.id', '=', 'pa.enrollment_id')->where('p.school_id', $school->getKey())
            ->where('p.status', 'validated')
            ->when(isset($filters['academic_year_id']), fn ($query) => $query->where('e.academic_year_id', $filters['academic_year_id']))
            ->when(isset($filters['class_id']), fn ($query) => $query->where('e.school_class_id', $filters['class_id']))
            ->select('p.paid_at', 'pa.amount')->orderBy('p.paid_at')->get()
            ->groupBy(fn ($allocation) => substr((string) $allocation->paid_at, 0, 7))
            ->map(fn ($allocations, $month) => ['month' => $month, 'amount' => (int) $allocations->sum('amount')])->values();
    }

    /** @param array<string, mixed> $data
     * @return array<int, array<int, string|int|float|null>>
     */
    private function exportRows(array $data): array
    {
        $rows = [['Section', 'Indicateur', 'Valeur']];
        foreach ($data as $section => $value) {
            if (is_array($value) && array_is_list($value)) {
                foreach ($value as $row) {
                    $rows[] = [$section, '', is_array($row) ? json_encode($row, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $row];
                }
            } elseif (is_array($value)) {
                foreach ($value as $key => $nestedValue) {
                    $rows[] = [$section, (string) $key, is_scalar($nestedValue) || $nestedValue === null ? $nestedValue : json_encode($nestedValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)];
                }
            } else {
                $rows[] = ['Résumé', (string) $section, $value];
            }
        }

        return $rows;
    }
}
