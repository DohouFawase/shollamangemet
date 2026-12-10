<?php

namespace App\Http\Controllers\Api\V1\Grades;

use App\Application\Services\Grades\GradeCalculationService;
use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Grades\GenerateBulletinsRequest;
use App\Http\Resources\Api\V1\Grades\BulletinResource;
use App\Models\Domain\Academics\Models\AcademicDecision;
use App\Models\Domain\Academics\Models\AcademicPeriod;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Attendance\Models\Attendance;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Grades\Models\Bulletin;
use App\Models\Domain\Grades\Models\Evaluation;
use App\Models\Domain\Grades\Models\Grade;
use App\Models\Domain\Grades\Models\GradeEnrollmentSummary;
use App\Models\Domain\Grades\Models\GradeSubjectAverage;
use App\Models\Domain\Schools\Models\School;
use App\Support\Notifications\NotificationService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BulletinController extends Controller
{
    public function index(Request $request, School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        $filters = $request->validate([
            'academic_period_id' => ['sometimes', 'uuid', Rule::exists('academic_periods', 'id')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())],
            'school_class_id' => ['sometimes', 'uuid', Rule::exists('school_classes', 'id')->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())],
            'status' => ['sometimes', Rule::in(['generated', 'validated', 'published'])],
            'per_page' => ['sometimes', 'integer', 'between:1,100'],
        ]);
        $query = Bulletin::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->with('enrollment.student', 'enrollment.schoolClass')
            ->when(isset($filters['academic_period_id']), fn ($builder) => $builder->where('academic_period_id', $filters['academic_period_id']))
            ->when(isset($filters['school_class_id']), fn ($builder) => $builder->whereHas('enrollment', fn ($enrollments) => $enrollments->where('school_class_id', $filters['school_class_id'])))
            ->when(isset($filters['status']), fn ($builder) => $builder->where('status', $filters['status']))
            ->latest();

        return response()->json(BulletinResource::collection($query->paginate($filters['per_page'] ?? 25))->response()->getData(true));
    }

    public function generate(GenerateBulletinsRequest $request, School $school, string $academicYearId, GradeCalculationService $calculator): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        $data = $request->validated();
        $period = AcademicPeriod::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())->findOrFail($data['academic_period_id']);
        $schoolClass = SchoolClass::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())->findOrFail($data['school_class_id']);
        $calculator->recalculateClassPeriod($school->getKey(), $schoolClass->getKey(), $period->getKey());
        $enrollments = Enrollment::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->where('school_class_id', $schoolClass->getKey())->whereIn('status', ['active', 'completed'])->with('student')->get();
        $pendingGrades = Grade::query()->where('school_id', $school->getKey())
            ->whereIn('evaluation_id', Evaluation::query()->where('school_id', $school->getKey())
                ->where('school_class_id', $schoolClass->getKey())->where('academic_period_id', $period->getKey())
                ->whereIn('status', ['published', 'closed'])->select('id'))
            ->whereIn('enrollment_id', $enrollments->modelKeys())->where('status', 'entered')->count();
        abort_if($pendingGrades > 0, 409, 'Validez toutes les notes saisies avant de générer les bulletins.');
        $generated = [];
        foreach ($enrollments as $enrollment) {
            $bulletin = Bulletin::query()->firstOrNew([
                'school_id' => $school->getKey(), 'enrollment_id' => $enrollment->getKey(),
                'academic_year_id' => $year->getKey(), 'academic_period_id' => $period->getKey(),
            ]);
            abort_if(in_array($bulletin->status, ['validated', 'published'], true), 409, 'Un bulletin déjà validé ou publié est conservé.');
            $snapshot = $this->buildSnapshot($school, $schoolClass, $year, $period, $enrollment);
            $pdf = Pdf::loadView('bulletins.period', ['snapshot' => $snapshot])->setPaper('a4', 'portrait');
            $path = "schools/{$school->getKey()}/bulletins/{$period->getKey()}/{$enrollment->getKey()}.pdf";
            Storage::disk('local')->put($path, $pdf->output());
            $bulletin->fill([
                'file_path' => $path, 'snapshot' => $snapshot, 'average' => $snapshot['results']['general_average'],
                'rank' => $snapshot['results']['rank'], 'status' => 'generated',
                'generated_by_user_id' => $request->user()->getKey(), 'published_at' => null,
                'validated_by_user_id' => null, 'validated_at' => null,
            ]);
            $bulletin->save();
            $generated[] = $bulletin;
        }

        return response()->json(['generated_count' => count($generated), 'bulletins' => BulletinResource::collection($generated)], 201);
    }

    public function validateBulletin(Request $request, School $school, string $academicYearId, string $bulletinId): JsonResponse
    {
        $bulletin = $this->bulletin($school, $academicYearId, $bulletinId);
        abort_unless($bulletin->status === 'generated', 409, 'Seul un bulletin généré peut être validé.');
        $bulletin->update(['status' => 'validated', 'validated_by_user_id' => $request->user()->getKey(), 'validated_at' => now()]);

        return response()->json(BulletinResource::make($bulletin->refresh()));
    }

    public function publish(School $school, string $academicYearId, string $bulletinId, NotificationService $notifications): JsonResponse
    {
        $bulletin = $this->bulletin($school, $academicYearId, $bulletinId);
        abort_unless($bulletin->status === 'validated', 409, 'Validez le bulletin avant de le publier.');
        $publishAt = $bulletin->academicPeriod?->bulletin_publish_at;
        abort_if($publishAt !== null && $publishAt->isFuture(), 409, 'La date de publication définie pour cette période n’est pas encore atteinte.');
        $bulletin->update(['status' => 'published', 'published_at' => now()]);
        $bulletin->load('enrollment.student.parentLinks.parentProfile.user', 'academicPeriod');
        $student = $bulletin->enrollment?->student;
        if ($student !== null) {
            $notifications->notifyParents($student->parentLinks, $school, 'grades', [
                'type' => 'bulletin_published', 'bulletin_id' => $bulletin->getKey(),
                'student_id' => $student->getKey(), 'period' => $bulletin->academicPeriod?->name,
                'message' => 'Le bulletin scolaire de votre enfant est disponible.',
            ], 'bulletins');
            $student->loadMissing('profile.user');
            if ($student->profile?->user !== null) {
                $notifications->send($student->profile->user, $school, 'grades', [
                    'type' => 'bulletin_published', 'bulletin_id' => $bulletin->getKey(),
                    'message' => 'Votre bulletin scolaire est disponible.',
                ]);
            }
        }

        return response()->json(BulletinResource::make($bulletin->refresh()));
    }

    public function download(School $school, string $academicYearId, string $bulletinId): StreamedResponse
    {
        $bulletin = $this->bulletin($school, $academicYearId, $bulletinId);
        abort_unless($bulletin->status === 'published' && $bulletin->file_path, 404);
        abort_unless(Storage::disk('local')->exists($bulletin->file_path), 404);

        return Storage::disk('local')->download($bulletin->file_path, "bulletin-{$bulletin->id}.pdf");
    }

    private function year(School $school, string $academicYearId): AcademicYear
    {
        return AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($academicYearId);
    }

    private function bulletin(School $school, string $yearId, string $bulletinId): Bulletin
    {
        return Bulletin::query()->where('school_id', $school->getKey())->where('academic_year_id', $yearId)->findOrFail($bulletinId);
    }

    /** @return array<string, mixed> */
    private function buildSnapshot(School $school, SchoolClass $schoolClass, AcademicYear $year, AcademicPeriod $period, Enrollment $enrollment): array
    {
        $settings = $school->gradeSettings()->first();
        $gradingRules = array_replace_recursive($settings?->grading_rules ?? [], $year->grading_rules ?? []);
        $summary = GradeEnrollmentSummary::query()->where('school_id', $school->getKey())->where('enrollment_id', $enrollment->getKey())
            ->where('scope_key', 'period:'.$period->getKey())->first();
        $subjectAverages = GradeSubjectAverage::query()->where('school_id', $school->getKey())->where('enrollment_id', $enrollment->getKey())
            ->where('scope_key', 'period:'.$period->getKey())->get()->keyBy('subject_id');
        $subjects = [];
        foreach ($schoolClass->subjectAssignments()->where('status', 'active')->with('subject')->get() as $assignment) {
            $average = $subjectAverages->get($assignment->subject_id);
            $evaluations = Evaluation::query()->where('school_id', $school->getKey())->where('school_class_id', $schoolClass->getKey())
                ->where('academic_period_id', $period->getKey())->where('subject_id', $assignment->subject_id)
                ->whereIn('status', ['published', 'closed'])->orderBy('scheduled_at')->get();
            $grades = Grade::query()->where('school_id', $school->getKey())->where('enrollment_id', $enrollment->getKey())
                ->whereIn('evaluation_id', $evaluations->modelKeys())->where('status', 'validated')->with('evaluation')->get();
            $subjects[] = [
                'name' => $assignment->subject?->name, 'coefficient' => $average?->subject_coefficient ?? $assignment->coefficient ?? 1,
                'average' => $average?->average, 'rank' => $average?->rank, 'weighted_points' => $average?->weighted_points,
                'evaluations' => $grades->map(fn (Grade $grade): array => [
                    'name' => $grade->evaluation?->name, 'type' => $grade->evaluation?->type,
                    'score' => $grade->score, 'maximum_score' => $grade->maximum_score,
                    'mark_status' => $grade->mark_status, 'comment' => $grade->teacher_comment,
                ])->all(),
                'appreciation' => $this->appreciation((float) ($average?->average ?? 0), $gradingRules),
            ];
        }
        $attendance = Attendance::query()->where('school_id', $school->getKey())->where('enrollment_id', $enrollment->getKey())
            ->whereBetween('attendance_date', [$period->starts_on, $period->ends_on]);
        $decision = AcademicDecision::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->where('enrollment_id', $enrollment->getKey())->first();

        return [
            'school' => [
                'name' => $school->name, 'address' => $school->address_line, 'city' => $school->city,
                'department' => $school->department, 'phone' => $school->phone, 'email' => $school->email,
                'director_name' => $school->director_name, 'logo_path' => $school->logo_path,
            ],
            'student' => [
                'id' => $enrollment->student?->id, 'first_name' => $enrollment->student?->first_name,
                'last_name' => $enrollment->student?->last_name,
                'identifier' => $enrollment->student?->schoolIdentifiers()->where('school_id', $school->getKey())->value('identifier'),
            ],
            'academic_year' => $year->name,
            'period' => ['name' => $period->name, 'starts_on' => $period->starts_on?->toDateString(), 'ends_on' => $period->ends_on?->toDateString()],
            'class' => $schoolClass->name,
            'subjects' => $subjects,
            'results' => [
                'general_average' => $summary?->average, 'rank' => $summary?->rank,
                'total_points' => $summary?->total_points, 'coefficient_total' => $summary?->coefficient_total,
                'reference_scale' => data_get($gradingRules, 'reference_scale', 20),
            ],
            'attendance' => ['absences' => (clone $attendance)->where('status', 'absent')->count(), 'tardies' => (clone $attendance)->where('status', 'late')->count()],
            'decision' => $decision ? ['decision' => $decision->decision, 'comment' => $decision->comment] : null,
            'generated_at' => now()->toDateTimeString(),
        ];
    }

    private function appreciation(float $average, array $gradingRules): ?string
    {
        foreach ($gradingRules['appreciation_bands'] ?? [] as $band) {
            if ($average >= (float) ($band['minimum'] ?? 0) && $average <= (float) ($band['maximum'] ?? 20)) {
                return $band['label'] ?? null;
            }
        }

        return null;
    }
}
