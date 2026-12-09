<?php

namespace App\Http\Controllers\Api\V1\Academics;

use App\Http\Controllers\Controller;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Grades\Models\Evaluation;
use App\Models\Domain\Grades\Models\SchoolGradeSetting;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Subjects\Models\ClassSubject;
use App\Http\Requests\Api\V1\Grades\StoreEvaluationRequest;
use App\Http\Requests\Api\V1\Grades\UpdateEvaluationRequest;
use App\Http\Resources\Api\V1\Grades\EvaluationResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\Rule;

class AcademicExamController extends Controller
{
    public function index(Request $request, School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        $query = $year->evaluations()->with(['academicPeriod', 'schoolClass', 'subject', 'teacherMembership.user'])->orderBy('scheduled_at');
        if ($request->user()->hasRole('Teacher')) {
            $query->whereHas('teacherMembership', fn ($membership) => $membership
                ->where('school_id', $school->getKey())->where('user_id', $request->user()->getKey())->where('status', 'active'));
        }

        return response()->json(EvaluationResource::collection($query->get()));
    }

    public function store(StoreEvaluationRequest $request, School $school, string $academicYearId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $data = $request->validated();
        $classSubject = $this->classSubject($school, $data['school_class_id'], $data['subject_id']);
        $schoolClass = SchoolClass::query()->where('school_id', $school->getKey())->findOrFail($data['school_class_id']);
        abort_unless($schoolClass->academic_year_id === $year->getKey(), 422, 'La classe doit appartenir à l’année scolaire sélectionnée.');
        $this->ensureTeacherAccess($request, $classSubject, $data['teacher_membership_id'] ?? null);
        $settings = SchoolGradeSetting::query()->firstOrCreate(['school_id' => $school->getKey()]);
        $this->ensureEvaluationType($data['type'], $settings);
        $this->assignSequenceAndEnforceCount($data, $school, $year, $settings);
        $data['teacher_membership_id'] ??= $classSubject->teacher_membership_id;
        abort_if($data['teacher_membership_id'] === null, 422, 'Aucun enseignant n’est affecté à cette matière et cette classe.');
        $data['maximum_score'] ??= $settings->default_maximum_score;
        $data['coefficient'] ??= 1;
        $data['status'] ??= 'draft';
        $data['published_at'] = $data['status'] === 'published' ? now() : null;
        $this->validateSchedule($data, $school, $year);
        $evaluation = $year->evaluations()->create([...$data, 'school_id' => $school->getKey(), 'created_by_user_id' => $request->user()->getKey()]);

        return response()->json(EvaluationResource::make($evaluation->load(['academicPeriod', 'schoolClass', 'subject', 'teacherMembership.user'])), 201);
    }

    public function update(UpdateEvaluationRequest $request, School $school, string $academicYearId, string $examId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $evaluation = $year->evaluations()->where('school_id', $school->getKey())->findOrFail($examId);
        abort_if($evaluation->status === 'closed', 409, 'Une évaluation clôturée ne peut plus être modifiée.');
        $this->ensureTeacherAccess($request, $this->classSubject($school, $evaluation->school_class_id, $evaluation->subject_id), $evaluation->teacher_membership_id);
        $data = $request->validated();
        if (isset($data['type'])) {
            $this->ensureEvaluationType($data['type'], SchoolGradeSetting::query()->firstOrCreate(['school_id' => $school->getKey()]));
            if ($data['type'] !== $evaluation->type) {
                $scope = [...$evaluation->getAttributes(), ...$data];
                $this->assignSequenceAndEnforceCount($scope, $school, $year, SchoolGradeSetting::query()->firstOrCreate(['school_id' => $school->getKey()]));
                $data['sequence_number'] = $scope['sequence_number'] ?? null;
            }
        }
        if (isset($data['teacher_membership_id'])) {
            $this->ensureTeacherAccess($request, $this->classSubject($school, $evaluation->school_class_id, $evaluation->subject_id), $data['teacher_membership_id']);
        }
        if (isset($data['maximum_score']) && $evaluation->grades()->exists()) {
            abort(409, 'Le barème ne peut pas changer après la saisie des notes.');
        }
        $this->validateSchedule([...$evaluation->getAttributes(), ...$data], $school, $year);
        if (isset($data['status']) && $data['status'] === 'published' && $evaluation->status !== 'published') {
            $data['published_at'] = now();
        }
        $evaluation->update($data);

        return response()->json(EvaluationResource::make($evaluation->refresh()->load(['academicPeriod', 'schoolClass', 'subject', 'teacherMembership.user'])));
    }

    public function destroy(School $school, string $academicYearId, string $examId): JsonResponse
    {
        $year = $this->year($school, $academicYearId);
        abort_if($year->status === 'closed', 409, 'Cette année scolaire est clôturée.');
        $evaluation = $year->evaluations()->where('school_id', $school->getKey())->findOrFail($examId);
        abort_if($evaluation->status === 'closed', 409, 'Cette évaluation est déjà clôturée.');
        $evaluation->update(['status' => 'closed', 'closed_at' => now()]);

        return response()->json(['message' => 'Évaluation clôturée.']);
    }

    private function year(School $school, string $academicYearId): AcademicYear
    {
        return AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($academicYearId);
    }

    /** @param array<string, mixed> $data */
    private function validateSchedule(array $data, School $school, AcademicYear $year): void
    {
        $scheduledAt = $data['scheduled_at'];
        if ($scheduledAt === null || $scheduledAt === '') {
            return;
        }
        abort_if($year->starts_on === null || $year->ends_on === null, 409, 'Définissez les dates de l’année scolaire avant de planifier un examen.');
        $date = Carbon::parse($scheduledAt)->toDateString();
        abort_unless(
            $date >= $year->starts_on->toDateString() && $date <= $year->ends_on->toDateString(),
            422,
            'La date de l’examen doit être comprise dans l’année scolaire.',
        );

        if (($data['academic_period_id'] ?? null) !== null) {
            $period = $year->periods()->where('school_id', $school->getKey())->findOrFail($data['academic_period_id']);
            abort_if($period->status === 'closed', 409, 'Cette période est clôturée.');
            abort_if($period->starts_on === null || $period->ends_on === null, 409, 'Définissez les dates de la période avant de planifier une évaluation.');
            abort_unless(
                $date >= $period->starts_on->toDateString() && $date <= $period->ends_on->toDateString(),
                422,
                'La date de l’examen doit être comprise dans la période choisie.',
            );
        }
    }

    private function classSubject(School $school, string $classId, string $subjectId): ClassSubject
    {
        SchoolClass::query()->where('school_id', $school->getKey())->where('status', 'active')->findOrFail($classId);

        return ClassSubject::query()->where('school_id', $school->getKey())->where('school_class_id', $classId)
            ->where('subject_id', $subjectId)->where('status', 'active')->with('teacherMembership.user')->firstOrFail();
    }

    private function ensureTeacherAccess(Request $request, ClassSubject $classSubject, ?string $teacherMembershipId): void
    {
        $teacherMembershipId ??= $classSubject->teacher_membership_id;
        abort_if($teacherMembershipId === null, 422, 'Sélectionnez un enseignant pour cette évaluation.');
        $membership = SchoolMembership::query()->where('school_id', $classSubject->school_id)->where('status', 'active')->with('user')->findOrFail($teacherMembershipId);
        abort_unless($membership->user?->hasRole('Teacher'), 422, 'Le membre sélectionné doit être un enseignant actif.');
        if ($request->user()->hasRole('Teacher')) {
            abort_unless($classSubject->teacher_membership_id === $request->user()->schoolMemberships()
                ->where('school_id', $classSubject->school_id)->where('status', 'active')->value('id')
                && $teacherMembershipId === $classSubject->teacher_membership_id, 403, 'Cette matière n’est pas affectée à votre compte.');
        }
    }

    private function ensureEvaluationType(string $type, SchoolGradeSetting $settings): void
    {
        $types = $settings->evaluation_types ?? [
            ['key' => 'interrogation', 'active' => true], ['key' => 'devoir_surveille', 'active' => true],
            ['key' => 'composition', 'active' => true], ['key' => 'pratique', 'active' => true],
            ['key' => 'orale', 'active' => true], ['key' => 'autre', 'active' => true],
        ];
        $activeTypes = collect($types)->where('active', true)->pluck('key')->all();
        abort_unless(in_array($type, $activeTypes, true), 422, 'Ce type d’évaluation n’est pas actif dans la configuration de l’établissement.');
    }

    /** @param array<string, mixed> $data */
    private function assignSequenceAndEnforceCount(array &$data, School $school, AcademicYear $year, SchoolGradeSetting $settings): void
    {
        $limit = $settings->evaluation_counts[$data['type']] ?? null;
        $query = Evaluation::query()->where('school_id', $school->getKey())->where('academic_year_id', $year->getKey())
            ->where('school_class_id', $data['school_class_id'])->where('subject_id', $data['subject_id'])
            ->where('academic_period_id', $data['academic_period_id'])->where('type', $data['type'])
            ->where('status', '!=', 'closed');
        $count = (clone $query)->count();
        abort_if($limit !== null && $count >= (int) $limit, 409, 'Le nombre configuré de ce type d’évaluation est déjà atteint pour cette matière et cette période.');
        if ($limit !== null) {
            $data['sequence_number'] ??= $count + 1;
            abort_if($data['sequence_number'] > (int) $limit, 422, 'Le numéro dépasse le nombre configuré pour ce type d’évaluation.');
        }
        if (($data['sequence_number'] ?? null) !== null) {
            abort_if($query->where('sequence_number', $data['sequence_number'])->exists(), 409, 'Ce numéro d’évaluation est déjà utilisé pour cette matière et cette période.');
        }
    }
}
