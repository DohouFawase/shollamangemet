<?php

namespace App\Http\Controllers\Api\V1\Grades;

use App\Application\Actions\Grades\RecordClassGradesAction;
use App\Application\DTOs\Grades\RecordClassGradesData;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Grades\StoreGradeRequest;
use App\Http\Requests\Api\V1\Grades\UpdateGradeRequest;
use App\Http\Resources\Api\V1\Grades\GradeResource;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Grades\Models\Evaluation;
use App\Models\Domain\Grades\Models\Grade;
use App\Models\Domain\Grades\Models\GradeEnrollmentSummary;
use App\Models\Domain\Grades\Models\SchoolGradeSetting;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Subjects\ClassSubject;
use App\Support\Notifications\NotificationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GradeController extends Controller
{
    public function index(Request $request, School $school, string $academicYearId, string $examId): JsonResponse
    {
        $evaluation = $this->evaluation($school, $academicYearId, $examId);
        $this->ensureTeacherCanAccess($request, $evaluation);
        $grades = $evaluation->grades()->where('school_id', $school->getKey())->with('enrollment.student')->orderBy('created_at')->get();

        return response()->json(GradeResource::collection($grades));
    }

    public function store(StoreGradeRequest $request, School $school, string $academicYearId, string $examId, RecordClassGradesAction $recordGrades): JsonResponse
    {
        $evaluation = $this->evaluation($school, $academicYearId, $examId);
        $this->ensureEvaluationOpen($evaluation);
        abort_unless($evaluation->status === 'published', 409, 'Publiez l’évaluation avant de saisir les notes.');
        $this->ensureTeacherCanAccess($request, $evaluation);
        $rows = $request->validated('grades');
        foreach ($rows as $row) {
            $enrollment = $evaluation->schoolClass->enrollments()->where('school_id', $school->getKey())
                ->where('academic_year_id', $academicYearId)->where('status', 'active')->findOrFail($row['enrollment_id']);
            if (($row['mark_status'] ?? 'graded') === 'graded') {
                abort_if(! array_key_exists('score', $row) || $row['score'] === null, 422, 'Une note est requise pour un élève évalué.');
            }
        }

        $grades = DB::transaction(fn () => $recordGrades->execute(new RecordClassGradesData(
            $rows, $school->getKey(), $evaluation->getKey(), $request->user()->getKey(), $request->validated('reason'),
        )));

        return response()->json(GradeResource::collection(collect($grades)->map(fn (Grade $grade) => $grade->load('enrollment.student'))));
    }

    public function update(UpdateGradeRequest $request, School $school, string $academicYearId, string $examId, string $gradeId): JsonResponse
    {
        $evaluation = $this->evaluation($school, $academicYearId, $examId);
        $this->ensureEvaluationOpen($evaluation);
        $grade = $evaluation->grades()->where('school_id', $school->getKey())->with('enrollment.student')->findOrFail($gradeId);
        $this->ensureTeacherCanAccess($request, $evaluation);
        $data = $request->validated();
        $markStatus = $data['mark_status'] ?? $grade->mark_status;
        $score = $data['score'] ?? $grade->score;
        abort_if($markStatus === 'graded' && $score === null, 422, 'Une note est requise pour un élève évalué.');
        abort_if($score !== null && (float) $score > (float) $evaluation->maximum_score, 422, 'La note dépasse le barème de cette évaluation.');
        if ($markStatus !== 'graded') {
            $score = null;
        }
        $this->audit($school->getKey(), $grade, $score, $markStatus, $request->user()->getKey(), $data['reason']);
        $grade->update([
            'score' => $score, 'mark_status' => $markStatus, 'teacher_comment' => $data['teacher_comment'] ?? $grade->teacher_comment,
            'entered_by_user_id' => $request->user()->getKey(), 'recorded_at' => now(), 'status' => 'entered',
            'validated_by_user_id' => null, 'validated_at' => null,
        ]);

        return response()->json(GradeResource::make($grade->refresh()->load('enrollment.student')));
    }

    public function destroy(Request $request, School $school, string $academicYearId, string $examId, string $gradeId): JsonResponse
    {
        $evaluation = $this->evaluation($school, $academicYearId, $examId);
        $this->ensureEvaluationOpen($evaluation);
        $this->ensureTeacherCanAccess($request, $evaluation);
        $data = $request->validate(['reason' => ['required', 'string', 'max:2000']]);
        $grade = $evaluation->grades()->where('school_id', $school->getKey())->findOrFail($gradeId);
        $this->audit($school->getKey(), $grade, null, null, $request->user()->getKey(), $data['reason']);
        $grade->delete();

        return response()->json(status: 204);
    }

    public function validateBatch(Request $request, School $school, string $academicYearId, string $examId, NotificationService $notifications): JsonResponse
    {
        $evaluation = $this->evaluation($school, $academicYearId, $examId);
        $this->ensureEvaluationOpen($evaluation);
        $this->ensureTeacherCanAccess($request, $evaluation);
        $data = $request->validate([
            'enrollment_ids' => ['sometimes', 'array', 'min:1', 'max:100'],
            'enrollment_ids.*' => ['uuid', 'distinct', Rule::exists('enrollments', 'id')->where('school_id', $school->getKey())->where('school_class_id', $evaluation->school_class_id)],
        ]);
        $grades = $evaluation->grades()->where('school_id', $school->getKey())->where('status', 'entered')
            ->when(isset($data['enrollment_ids']), fn ($query) => $query->whereIn('enrollment_id', $data['enrollment_ids']))->get();
        abort_if($grades->isEmpty(), 409, 'Aucune note en attente de validation.');
        $evaluation->loadMissing(['subject', 'academicPeriod']);
        foreach ($grades as $grade) {
            $grade->update(['status' => 'validated', 'validated_by_user_id' => $request->user()->getKey(), 'validated_at' => now()]);
            $this->audit($school->getKey(), $grade, $grade->score, $grade->mark_status, $request->user()->getKey(), 'Validation des notes');
            $grade->load('enrollment.student.parentLinks.parentProfile.user');
            $student = $grade->enrollment?->student;
            if ($student !== null) {
                $notifications->notifyParents($student->parentLinks, $school, 'grades', [
                    'type' => 'grade_published', 'grade_id' => $grade->getKey(),
                    'evaluation_id' => $evaluation->getKey(), 'subject' => $evaluation->subject?->name,
                    'period' => $evaluation->academicPeriod?->name,
                    'message' => 'Une nouvelle note a été publiée pour votre enfant.',
                ], 'grades');
                $student->loadMissing('profile.user');
                if ($student->profile?->user !== null) {
                    $notifications->send($student->profile->user, $school, 'grades', [
                        'type' => 'grade_published', 'grade_id' => $grade->getKey(),
                        'evaluation_id' => $evaluation->getKey(), 'subject' => $evaluation->subject?->name,
                        'message' => 'Une nouvelle note est disponible.',
                    ]);
                }
            }
        }

        return response()->json(['validated_count' => $grades->count()]);
    }

    public function history(Request $request, School $school, string $academicYearId, string $examId, string $gradeId): JsonResponse
    {
        $evaluation = $this->evaluation($school, $academicYearId, $examId);
        $this->ensureTeacherCanAccess($request, $evaluation);
        $evaluation->grades()->where('school_id', $school->getKey())->findOrFail($gradeId);

        return response()->json(DB::table('grade_change_audits')->where('school_id', $school->getKey())
            ->where('evaluation_id', $evaluation->getKey())->where('grade_id', $gradeId)->orderBy('created_at')->get());
    }

    public function classSummary(Request $request, School $school, string $academicYearId): JsonResponse
    {
        $year = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($academicYearId);
        $data = $request->validate([
            'class_id' => ['required', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())],
            'period_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('academic_periods', 'id')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())],
        ]);
        if ($request->user()->hasRole('Teacher')) {
            $hasAssignment = ClassSubject::query()
                ->where('school_id', $school->getKey())->where('school_class_id', $data['class_id'])
                ->where('status', 'active')->whereHas('teacherMembership', fn ($query) => $query
                ->where('user_id', $request->user()->getKey())->where('status', 'active'))
                ->exists();
            abort_unless($hasAssignment, 403, 'Cette classe ne vous est pas affectée.');
        }
        $scope = isset($data['period_id']) ? 'period:'.$data['period_id'] : 'annual';
        $query = GradeEnrollmentSummary::query()->where('school_id', $school->getKey())
            ->where('school_class_id', $data['class_id'])->where('academic_year_id', $year->getKey())->where('scope_key', $scope);
        $summaries = (clone $query)->with('enrollment.student')->orderBy('rank')->get();
        $averages = $summaries->whereNotNull('average')->pluck('average')->map(fn ($value): float => (float) $value);
        $settings = SchoolGradeSetting::query()->where('school_id', $school->getKey())->first();
        $passAverage = (float) data_get($year->grading_rules, 'pass_average', data_get($settings?->grading_rules, 'pass_average', 10));

        return response()->json([
            'scope' => $scope,
            'student_count' => $summaries->count(),
            'graded_count' => $averages->count(),
            'class_average' => $averages->isEmpty() ? null : round($averages->avg(), 2),
            'highest_average' => $averages->isEmpty() ? null : $averages->max(),
            'lowest_average' => $averages->isEmpty() ? null : $averages->min(),
            'pass_average' => $passAverage,
            'students_with_average' => $averages->filter(fn (float $average): bool => $average >= $passAverage)->count(),
            'success_rate' => $averages->isEmpty() ? null : round($averages->filter(fn (float $average): bool => $average >= $passAverage)->count() / $averages->count() * 100, 2),
            'students' => $summaries->map(fn ($summary) => [
                'enrollment_id' => $summary->enrollment_id,
                'student' => ['id' => $summary->enrollment?->student?->id, 'name' => trim(($summary->enrollment?->student?->first_name ?? '').' '.($summary->enrollment?->student?->last_name ?? ''))],
                'average' => $summary->average, 'rank' => $summary->rank,
            ]),
        ]);
    }

    private function evaluation(School $school, string $academicYearId, string $examId): Evaluation
    {
        return Evaluation::query()->where('school_id', $school->getKey())->where('academic_year_id', $academicYearId)->findOrFail($examId);
    }

    private function ensureEvaluationOpen(Evaluation $evaluation): void
    {
        abort_if($evaluation->status === 'closed', 409, 'Cette évaluation est clôturée.');
        abort_if($evaluation->academicPeriod?->status === 'closed', 409, 'Cette période est clôturée.');
        abort_if($evaluation->academicPeriod?->grade_entry_deadline?->endOfDay()->isPast(), 409, 'Le délai de saisie des notes est dépassé.');
    }

    private function ensureTeacherCanAccess(Request $request, Evaluation $evaluation): void
    {
        if ($request->user()->hasRole('Teacher')) {
            abort_unless($evaluation->teacherMembership?->user_id === $request->user()->getKey()
                && $evaluation->teacherMembership?->status === 'active', 403, 'Cette évaluation ne vous est pas affectée.');
        }
    }

    private function audit(string $schoolId, Grade $grade, mixed $newScore, ?string $newMarkStatus, string $userId, string $reason): void
    {
        DB::table('grade_change_audits')->insert([
            'id' => (string) Str::uuid(), 'school_id' => $schoolId, 'grade_id' => $grade->getKey(),
            'evaluation_id' => $grade->evaluation_id, 'enrollment_id' => $grade->enrollment_id,
            'old_score' => $grade->score, 'new_score' => $newScore, 'old_mark_status' => $grade->mark_status,
            'new_mark_status' => $newMarkStatus, 'changed_by_user_id' => $userId, 'reason' => $reason, 'created_at' => now(),
        ]);
    }
}
