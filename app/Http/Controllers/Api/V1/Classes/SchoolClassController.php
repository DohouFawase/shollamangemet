<?php

namespace App\Http\Controllers\Api\V1\Classes;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Classes\SchoolClassResource;
use App\Models\Domain\Academics\Models\AcademicYear;
use App\Models\Domain\Classes\Models\SchoolClass;
use App\Models\Domain\Classes\Models\SchoolRoom;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolLevel;
use App\Models\Domain\Schools\Models\SchoolMembership;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class SchoolClassController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'include_archived' => ['sometimes', 'boolean'],
        ]);
        $classes = $school->classes()
            ->where('academic_year_id', $data['academic_year_id'])
            ->when(! ($data['include_archived'] ?? false), fn ($query) => $query->where('status', 'active'))
            ->with(['academicYear', 'schoolLevel', 'responsibleTeacher.user', 'room'])
            ->withCount(['enrollments as students_count' => fn ($query) => $query
                ->where('status', 'active')->where('academic_year_id', $data['academic_year_id'])])
            ->orderBy('name')
            ->get();

        return response()->json(SchoolClassResource::collection($classes));
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'academic_year_id' => ['required', 'uuid', Rule::exists('academic_years', 'id')->where('school_id', $school->getKey())],
            'school_level_id' => ['required', 'uuid', Rule::exists('school_levels', 'id')->where('school_id', $school->getKey())->where('is_active', true)],
            'name' => ['required', 'string', 'max:100', Rule::unique('school_classes', 'name')->where('school_id', $school->getKey())->where('academic_year_id', $request->input('academic_year_id'))],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'teacher_subject_limit' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'teacher_membership_id' => ['nullable', 'uuid', Rule::exists('school_memberships', 'id')->where('school_id', $school->getKey())->where('status', 'active')],
            'room_id' => ['nullable', 'uuid', Rule::exists('school_rooms', 'id')->where('school_id', $school->getKey())->where('is_active', true)],
        ]);
        $level = SchoolLevel::query()->where('school_id', $school->getKey())->findOrFail($data['school_level_id']);
        $academicYear = AcademicYear::query()->where('school_id', $school->getKey())->findOrFail($data['academic_year_id']);
        abort_if($academicYear->status === 'closed', 409, 'Une classe ne peut pas être ajoutée à une année clôturée.');
        if (! array_key_exists('teacher_subject_limit', $data)) {
            $data['teacher_subject_limit'] = $this->defaultTeacherSubjectLimit($level->cycle);
        }
        $this->ensureTeacherMembership($school, $data['teacher_membership_id'] ?? null);
        $this->ensureRoomCapacity($data['room_id'] ?? null, $data['capacity'] ?? null);

        $schoolClass = $school->classes()->create([
            ...$data,
            'level' => $level->name,
            'status' => 'active',
        ]);

        return response()->json(SchoolClassResource::make($schoolClass->load(['academicYear', 'schoolLevel', 'responsibleTeacher.user', 'room'])), 201);
    }

    public function show(School $school, SchoolClass $schoolClass): JsonResponse
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        $schoolClass->load(['academicYear', 'schoolLevel', 'responsibleTeacher.user', 'room'])
            ->loadCount(['enrollments as students_count' => fn ($query) => $query->where('status', 'active')]);

        return response()->json(SchoolClassResource::make($schoolClass));
    }

    public function update(Request $request, School $school, SchoolClass $schoolClass): JsonResponse
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        abort_if($schoolClass->status === 'archived', 409, 'Cette classe est archivée.');
        $data = $request->validate([
            'school_level_id' => ['sometimes', 'required', 'uuid', Rule::exists('school_levels', 'id')->where('school_id', $school->getKey())->where('is_active', true)],
            'name' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('school_classes', 'name')->where('school_id', $school->getKey())->where('academic_year_id', $schoolClass->academic_year_id)->ignore($schoolClass->getKey())],
            'capacity' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10000'],
            'teacher_subject_limit' => ['sometimes', 'nullable', 'integer', 'min:1', 'max:100'],
            'teacher_membership_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_memberships', 'id')->where('school_id', $school->getKey())->where('status', 'active')],
            'room_id' => ['sometimes', 'nullable', 'uuid', Rule::exists('school_rooms', 'id')->where('school_id', $school->getKey())->where('is_active', true)],
        ]);
        if (array_key_exists('school_level_id', $data)) {
            $level = SchoolLevel::query()->where('school_id', $school->getKey())->findOrFail($data['school_level_id']);
            $data['level'] = $level->name;
            if (! array_key_exists('teacher_subject_limit', $data)) {
                $data['teacher_subject_limit'] = $this->defaultTeacherSubjectLimit($level->cycle);
            }
        }
        if (array_key_exists('teacher_subject_limit', $data)) {
            $this->ensureExistingAssignmentsRespectTeacherLimit($schoolClass, $data['teacher_subject_limit']);
        }
        if (array_key_exists('teacher_membership_id', $data)) {
            $this->ensureTeacherMembership($school, $data['teacher_membership_id']);
        }
        $capacity = array_key_exists('capacity', $data) ? $data['capacity'] : $schoolClass->capacity;
        abort_if($capacity !== null && $schoolClass->enrollments()->where('status', 'active')->count() > $capacity, 409, 'La capacité ne peut pas être inférieure à l’effectif actuel.');
        $roomId = array_key_exists('room_id', $data) ? $data['room_id'] : $schoolClass->room_id;
        $this->ensureRoomCapacity($roomId, $capacity);
        $schoolClass->update($data);

        return response()->json(SchoolClassResource::make($schoolClass->refresh()->load(['academicYear', 'schoolLevel', 'responsibleTeacher.user', 'room'])));
    }

    public function destroy(School $school, SchoolClass $schoolClass): JsonResponse
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        abort_if($schoolClass->enrollments()->where('status', 'active')->exists(), 409, 'Déplacez ou clôturez les inscriptions avant d’archiver cette classe.');
        $schoolClass->update(['status' => 'archived', 'archived_at' => now()]);

        return response()->json(['message' => 'Classe archivée.']);
    }

    public function students(School $school, SchoolClass $schoolClass): JsonResponse
    {
        $this->ensureClassBelongsToSchool($school, $schoolClass);
        $enrollments = $schoolClass->enrollments()
            ->where('school_id', $school->getKey())
            ->where('academic_year_id', $schoolClass->academic_year_id)
            ->where('status', 'active')
            ->with(['student', 'student.schoolIdentifiers' => fn ($query) => $query->where('school_id', $school->getKey())])
            ->get();

        return response()->json($enrollments->map(fn ($enrollment) => [
            'enrollment_id' => $enrollment->id,
            'student_id' => $enrollment->student?->id,
            'first_name' => $enrollment->student?->first_name,
            'last_name' => $enrollment->student?->last_name,
            'student_identifier' => $enrollment->student?->schoolIdentifiers->first()?->identifier,
            'enrolled_at' => $enrollment->started_at,
        ]));
    }

    private function ensureTeacherMembership(School $school, ?string $membershipId): void
    {
        if ($membershipId === null) {
            return;
        }
        $membership = SchoolMembership::query()->where('school_id', $school->getKey())->where('status', 'active')->with('user')->findOrFail($membershipId);
        abort_unless($membership->user?->hasRole('Teacher'), 422, 'Le responsable doit avoir le rôle enseignant dans cet établissement.');
    }

    private function ensureRoomCapacity(?string $roomId, ?int $classCapacity): void
    {
        if ($roomId === null || $classCapacity === null) {
            return;
        }
        $roomCapacity = SchoolRoom::query()->whereKey($roomId)->value('capacity');
        abort_if($roomCapacity !== null && $classCapacity > $roomCapacity, 422, 'La capacité de la classe dépasse celle de la salle.');
    }

    private function defaultTeacherSubjectLimit(string $cycle): ?int
    {
        return str_contains(mb_strtolower($cycle), 'prim') ? null : 1;
    }

    private function ensureExistingAssignmentsRespectTeacherLimit(SchoolClass $schoolClass, ?int $limit): void
    {
        if ($limit === null) {
            return;
        }

        $hasExcessAssignments = $schoolClass->subjectAssignments()
            ->where('status', 'active')
            ->whereNotNull('teacher_membership_id')
            ->select('teacher_membership_id')
            ->groupBy('teacher_membership_id')
            ->havingRaw('COUNT(*) > ?', [$limit])
            ->exists();

        abort_if($hasExcessAssignments, 409, 'La limite choisie est inférieure aux matières déjà affectées à un enseignant dans cette classe.');
    }

    private function ensureClassBelongsToSchool(School $school, SchoolClass $schoolClass): void
    {
        abort_unless((string) $schoolClass->school_id === (string) $school->getKey(), 404);
    }
}
