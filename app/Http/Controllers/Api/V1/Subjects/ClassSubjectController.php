<?php

namespace App\Http\Controllers\Api\V1\Subjects;

use App\Http\Controllers\Controller;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Subjects\Models\ClassSubject;
use App\Models\Domain\Subjects\Models\Subject;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ClassSubjectController extends Controller
{
    public function index(Request $request, School $school, SchoolClass $schoolClass): JsonResponse
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        $assignments = $schoolClass->subjectAssignments()
            ->where('status', 'active')
            ->with(['subject', 'teacherMembership.user'])
            ->orderBy('created_at')
            ->get();

        return response()->json($assignments->map(fn (ClassSubject $assignment) => $this->toArray($assignment)));
    }

    public function store(Request $request, School $school, SchoolClass $schoolClass): JsonResponse
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        abort_if($schoolClass->status !== 'active', 409, 'Cette classe est archivée.');
        $data = $request->validate($this->rules($school, $schoolClass));
        $subject = Subject::query()->where('school_id', $school->getKey())->findOrFail($data['subject_id']);
        abort_if($subject->status !== 'active', 422, 'Une matière archivée ne peut pas être affectée.');
        $levelSetting = $subject->levelSettings()->where('school_level_id', $schoolClass->school_level_id)->first();
        abort_if($levelSetting === null, 422, 'Configurez d’abord cette matière pour le niveau de la classe.');
        $this->ensureTeacher($school, $data['teacher_membership_id'] ?? null);
        $this->ensureTeacherSubjectLimit($schoolClass, $data['teacher_membership_id'] ?? null);

        $assignment = $schoolClass->subjectAssignments()->create([
            ...$data,
            'school_id' => $school->getKey(),
            'coefficient' => $data['coefficient'] ?? $levelSetting->coefficient,
            'maximum_score' => $data['maximum_score'] ?? $levelSetting->maximum_score,
            'is_required' => $data['is_required'] ?? $levelSetting->is_required,
            'status' => 'active',
        ]);

        return response()->json($this->toArray($assignment->load(['subject', 'teacherMembership.user'])), 201);
    }

    public function update(Request $request, School $school, SchoolClass $schoolClass, ClassSubject $classSubject): JsonResponse
    {
        $this->ensureAssignmentBelongsToClass($school, $schoolClass, $classSubject);
        abort_if($classSubject->status !== 'active', 409, 'Cette affectation est archivée.');
        $data = $request->validate([
            'teacher_membership_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_memberships', 'id')->where('school_id', $school->getKey())->where('status', 'active')],
            'coefficient' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:1000'],
            'maximum_score' => ['sometimes', 'required', 'numeric', 'gt:0', 'max:10000'],
            'is_required' => ['sometimes', 'required', 'boolean'],
        ]);
        if (array_key_exists('teacher_membership_id', $data)) {
            $this->ensureTeacher($school, $data['teacher_membership_id']);
            $this->ensureTeacherSubjectLimit($schoolClass, $data['teacher_membership_id'], $classSubject->getKey());
        }
        $classSubject->update($data);

        return response()->json($this->toArray($classSubject->refresh()->load(['subject', 'teacherMembership.user'])));
    }

    public function destroy(School $school, SchoolClass $schoolClass, ClassSubject $classSubject): JsonResponse
    {
        $this->ensureAssignmentBelongsToClass($school, $schoolClass, $classSubject);
        $classSubject->update(['status' => 'archived']);

        return response()->json(['message' => 'Affectation de matière archivée.']);
    }

    /** @return array<string, mixed> */
    private function rules(School $school, SchoolClass $schoolClass): array
    {
        return [
            'subject_id' => ['required', 'uuid', Rule::exists('subjects', 'id')->where('school_id', $school->getKey())],
            'teacher_membership_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_memberships', 'id')->where('school_id', $school->getKey())->where('status', 'active')],
            'coefficient' => ['sometimes', 'numeric', 'gt:0', 'max:1000'],
            'maximum_score' => ['sometimes', 'numeric', 'gt:0', 'max:10000'],
            'is_required' => ['sometimes', 'boolean'],
        ];
    }

    private function ensureTeacher(School $school, ?string $membershipId): void
    {
        if ($membershipId === null) {
            return;
        }
        $membership = SchoolMembership::query()->where('school_id', $school->getKey())->where('status', 'active')->with('user')->findOrFail($membershipId);
        abort_unless($membership->user?->hasRole('Teacher'), 422, 'L’enseignant doit avoir le rôle Teacher dans cet établissement.');
    }

    private function ensureTeacherSubjectLimit(SchoolClass $schoolClass, ?string $membershipId, ?string $exceptAssignmentId = null): void
    {
        $limit = $schoolClass->teacher_subject_limit;
        if ($membershipId === null || $limit === null) {
            return;
        }

        $activeAssignmentCount = $schoolClass->subjectAssignments()
            ->where('status', 'active')
            ->where('teacher_membership_id', $membershipId)
            ->when($exceptAssignmentId !== null, fn ($query) => $query->where('id', '!=', $exceptAssignmentId))
            ->count();

        abort_if(
            $activeAssignmentCount >= $limit,
            422,
            "Cet enseignant a déjà atteint la limite de {$limit} matière(s) dans cette classe.",
        );
    }

    private function ensureClassBelongsToSchool(School $school, SchoolClass $schoolClass): void
    {
        abort_unless((string) $schoolClass->school_id === (string) $school->getKey(), 404);
    }

    private function ensureAssignmentBelongsToClass(School $school, SchoolClass $schoolClass, ClassSubject $classSubject): void
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        abort_unless(
            (string) $classSubject->school_id === (string) $school->getKey()
            && (string) $classSubject->school_class_id === (string) $schoolClass->getKey(),
            404,
        );
    }

    /** @return array<string, mixed> */
    private function toArray(ClassSubject $assignment): array
    {
        return [
            'id' => $assignment->id,
            'subject' => [
                'id' => $assignment->subject?->id,
                'name' => $assignment->subject?->name,
                'code' => $assignment->subject?->code,
            ],
            'coefficient' => $assignment->coefficient,
            'maximum_score' => $assignment->maximum_score,
            'is_required' => $assignment->is_required,
            'teacher' => $assignment->teacherMembership?->user ? [
                'membership_id' => $assignment->teacherMembership->id,
                'user_id' => $assignment->teacherMembership->user->id,
                'name' => $assignment->teacherMembership->user->name,
            ] : null,
        ];
    }
}
