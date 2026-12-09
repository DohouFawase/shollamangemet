<?php

namespace App\Http\Controllers\Api\V1\Teachers;

use App\Http\Controllers\Controller;
use App\Http\Resources\Api\V1\Teachers\TeacherProfileResource;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Teachers\Models\TeacherAvailability;
use App\Models\Domain\Teachers\Models\TeacherProfile;
use App\Models\Domain\Timetables\Models\TimetableSlot;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Spatie\Permission\PermissionRegistrar;

class TeacherProfileController extends Controller
{
    public function index(Request $request, School $school): JsonResponse
    {
        $profiles = TeacherProfile::query()
            ->whereHas('schoolMembership', fn ($query) => $query->where('school_id', $school->getKey())->where('status', 'active'))
            ->with(['schoolMembership.user'])
            ->when($request->boolean('include_inactive'), fn ($query) => $query, fn ($query) => $query->where('professional_status', 'active'))
            ->orderBy('created_at')
            ->get();

        return response()->json(TeacherProfileResource::collection($profiles));
    }

    public function store(Request $request, School $school): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['required', 'uuid', Rule::exists('users', 'id')],
            ...$this->profileRules(),
        ]);
        $user = User::query()->findOrFail($data['user_id']);
        abort_if($user->studentProfile()->exists() || $user->parentProfile()->exists(), 422, 'Ce compte ne peut pas être affecté comme enseignant.');
        unset($data['user_id']);

        $profile = DB::transaction(function () use ($school, $user, $data): TeacherProfile {
            $membership = SchoolMembership::query()->firstOrCreate(
                ['school_id' => $school->getKey(), 'user_id' => $user->getKey()],
                ['status' => 'active', 'joined_at' => now()],
            );
            abort_if($membership->status !== 'active', 409, 'Réactivez l’adhésion à l’établissement avant de créer le profil enseignant.');

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($school->getKey());
            try {
                $user->unsetRelation('roles')->unsetRelation('permissions');
                if (! $user->hasRole('Teacher')) {
                    $user->assignRole('Teacher');
                }
            } finally {
                $registrar->setPermissionsTeamId($previousTeamId);
                $user->unsetRelation('roles')->unsetRelation('permissions');
            }

            return $membership->teacherProfile()->create($data);
        });

        return response()->json(TeacherProfileResource::make($profile->load('schoolMembership.user')), 201);
    }

    public function show(School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);

        return response()->json(TeacherProfileResource::make($teacherProfile->load('schoolMembership.user')));
    }

    public function update(Request $request, School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);
        $data = $request->validate($this->profileRules(true));
        $teacherProfile->update($data);
        if (isset($data['professional_status'])) {
            $teacherProfile->schoolMembership()->update([
                'status' => $data['professional_status'] === 'active' ? 'active' : 'inactive',
            ]);
        }

        return response()->json(TeacherProfileResource::make($teacherProfile->refresh()->load('schoolMembership.user')));
    }

    public function destroy(School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);
        $teacherProfile->update(['professional_status' => 'left', 'left_on' => $teacherProfile->left_on ?? now()->toDateString()]);
        $teacherProfile->schoolMembership()->update(['status' => 'inactive']);
        $teacherProfile->schoolMembership->teachingAssignments()->where('status', 'active')->update(['status' => 'inactive']);

        return response()->json(['message' => 'Enseignant désactivé pour cet établissement.']);
    }

    public function assignments(School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);
        $assignments = $teacherProfile->schoolMembership->teachingAssignments()
            ->with(['subject', 'schoolClass.academicYear', 'schoolClass.schoolLevel'])
            ->orderBy('created_at')
            ->get()
            ->map(fn ($assignment) => [
                'id' => $assignment->id,
                'status' => $assignment->status,
                'subject' => ['id' => $assignment->subject?->id, 'name' => $assignment->subject?->name, 'code' => $assignment->subject?->code],
                'class' => ['id' => $assignment->schoolClass?->id, 'name' => $assignment->schoolClass?->name, 'level' => $assignment->schoolClass?->schoolLevel?->name],
                'academic_year' => $assignment->schoolClass?->academicYear?->name,
                'coefficient' => $assignment->coefficient,
            ]);

        return response()->json($assignments);
    }

    public function assignmentHistory(School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);

        return response()->json($teacherProfile->schoolMembership->teachingAssignmentHistory()
            ->where('school_id', $school->getKey())->latest()->get());
    }

    public function timetable(School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);
        $classIds = $teacherProfile->schoolMembership->teachingAssignments()->where('status', 'active')->pluck('school_class_id');
        $slots = TimetableSlot::query()
            ->whereHas('timetable', fn ($query) => $query->where('school_id', $school->getKey())
                ->whereIn('school_class_id', $classIds)
                ->where('status', 'published')
                ->whereHas('schoolClass.subjectAssignments', fn ($assignment) => $assignment
                    ->where('teacher_membership_id', $teacherProfile->school_membership_id)
                    ->where('status', 'active')
                    ->whereColumn('class_subjects.subject_id', 'timetable_slots.subject_id')))
            ->with(['subject', 'timetable.schoolClass.academicYear'])
            ->orderBy('day_of_week')->orderBy('starts_at')->get();

        return response()->json($slots->map(fn ($slot) => [
            'id' => $slot->id,
            'day_of_week' => $slot->day_of_week,
            'starts_at' => $slot->starts_at,
            'ends_at' => $slot->ends_at,
            'room' => $slot->room,
            'subject' => ['id' => $slot->subject?->id, 'name' => $slot->subject?->name],
            'class' => ['id' => $slot->timetable?->schoolClass?->id, 'name' => $slot->timetable?->schoolClass?->name],
            'academic_year' => $slot->timetable?->schoolClass?->academicYear?->name,
        ]));
    }

    public function availabilities(School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);

        return response()->json($teacherProfile->availabilities()->where('school_id', $school->getKey())->orderBy('day_of_week')->orderBy('starts_at')->get());
    }

    public function storeAvailability(Request $request, School $school, TeacherProfile $teacherProfile): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);
        $data = $request->validate([
            'day_of_week' => ['required', 'integer', 'between:1,7'],
            'starts_at' => ['required', 'date_format:H:i'],
            'ends_at' => ['required', 'date_format:H:i', 'after:starts_at'],
            'is_available' => ['sometimes', 'boolean'],
            'note' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);
        $availability = $teacherProfile->availabilities()->create([...$data, 'school_id' => $school->getKey()]);

        return response()->json($availability, 201);
    }

    public function destroyAvailability(School $school, TeacherProfile $teacherProfile, TeacherAvailability $teacherAvailability): JsonResponse
    {
        $this->ensureProfileBelongsToSchool($school, $teacherProfile);
        abort_unless(
            (string) $teacherAvailability->school_id === (string) $school->getKey()
            && (string) $teacherAvailability->school_membership_id === (string) $teacherProfile->school_membership_id,
            404,
        );
        $teacherAvailability->delete();

        return response()->json(status: 204);
    }

    /** @return array<string, array<mixed>> */
    private function profileRules(bool $sometimes = false): array
    {
        $required = $sometimes ? 'sometimes' : 'nullable';

        return [
            'phone' => [$required, 'nullable', 'string', 'max:50'],
            'address' => [$required, 'nullable', 'string', 'max:255'],
            'qualifications' => [$required, 'array'],
            'qualifications.*' => ['string', 'max:255'],
            'specialties' => [$required, 'array'],
            'specialties.*' => ['string', 'max:100'],
            'professional_status' => [$required, Rule::in(['active', 'on_leave', 'suspended', 'left'])],
            'hired_on' => [$required, 'nullable', 'date'],
            'left_on' => [$required, 'nullable', 'date', 'after_or_equal:hired_on'],
            'notes' => [$required, 'nullable', 'string', 'max:5000'],
        ];
    }

    private function ensureProfileBelongsToSchool(School $school, TeacherProfile $teacherProfile): void
    {
        abort_unless(
            $teacherProfile->schoolMembership()->where('school_id', $school->getKey())->exists(),
            404,
        );
    }
}
