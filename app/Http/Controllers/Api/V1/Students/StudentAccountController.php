<?php

namespace App\Http\Controllers\Api\V1\Students;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Students\StoreStudentRequest;
use App\Http\Resources\Api\V1\Students\StudentResource;
use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Students\Models\StudentIdentifier;
use App\Models\Domain\Students\Models\StudentProfile;
use App\Models\Role;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;

class StudentAccountController extends Controller
{
    public function store(
        StoreStudentRequest $request,
        School $school,
        SchoolRoleRegistry $roleRegistry,
    ): JsonResponse {
        $validated = $request->validated();
        $temporaryPassword = Str::password(20);
        $settings = $school->authSettings;

        abort_unless($settings->student_accounts_enabled, 403, 'Student accounts are disabled for this school.');

        $student = DB::transaction(function () use ($validated, $school, $temporaryPassword, $settings, $roleRegistry): Student {
            $student = Student::create([
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'birth_place' => $validated['birth_place'] ?? null,
            ]);

            $user = User::create([
                'name' => trim($validated['first_name'].' '.$validated['last_name']),
                'email' => mb_strtolower($validated['email']),
                'password' => $temporaryPassword,
                'is_active' => true,
                'must_change_password' => $settings->temporary_password_change_required,
            ]);

            StudentProfile::create([
                'user_id' => $user->getKey(),
                'student_id' => $student->getKey(),
                'status' => 'active',
            ]);

            $enrollment = Enrollment::create([
                'school_id' => $school->getKey(),
                'student_id' => $student->getKey(),
                'status' => 'active',
                'started_at' => now(),
            ]);
            $identifier = $validated['student_identifier'] ?? $this->generateIdentifier($school);
            StudentIdentifier::create([
                'school_id' => $school->getKey(),
                'student_id' => $student->getKey(),
                'identifier' => $identifier,
                'is_active' => true,
            ]);

            $registrar = app(PermissionRegistrar::class);
            $previousTeamId = $registrar->getPermissionsTeamId();
            $registrar->setPermissionsTeamId($school->getKey());

            try {
                $roleRegistry->syncSchoolRoles($school);
                $user->assignRole(Role::findByName('Student', 'api'));
            } finally {
                $registrar->setPermissionsTeamId($previousTeamId);
            }

            return $student->setRelation('profile', $student->profile()->first());
        });

        $student->load('profile.user');

        return response()->json([
            'student' => StudentResource::make($student),
            'enrollment' => $student->enrollments()->where('school_id', $school->getKey())->first(),
            'student_identifier' => $student->schoolIdentifiers()->where('school_id', $school->getKey())->value('identifier'),
            'temporary_password' => $temporaryPassword,
            'message' => 'The temporary password is shown once. Share it with the student through a secure channel.',
        ], 201);
    }

    private function generateIdentifier(School $school): string
    {
        do {
            $identifier = 'ELV-'.now()->format('Y').'-'.Str::upper(Str::random(8));
        } while (StudentIdentifier::query()->where('school_id', $school->getKey())->where('identifier', $identifier)->exists());

        return $identifier;
    }

    public function setStatus(Request $request, School $school, string $studentId): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:active,suspended']]);
        $enrollment = Enrollment::query()->where('school_id', $school->id)
            ->where('student_id', $studentId)->firstOrFail();
        $active = $data['status'] === 'active';
        DB::transaction(function () use ($enrollment, $school, $studentId, $active, $data): void {
            $enrollment->update([
                'status' => $data['status'],
                'ended_at' => $active ? null : now(),
            ]);
            StudentIdentifier::query()->where('school_id', $school->id)
                ->where('student_id', $studentId)
                ->update(['is_active' => $active]);
        });

        return response()->json([
            'student_id' => $studentId,
            'status' => $data['status'],
            'message' => 'Student access in this school was updated. The global account and school record were preserved.',
        ]);
    }

    public function loginHistory(School $school, string $studentId): JsonResponse
    {
        $student = Student::query()->whereKey($studentId)
            ->whereHas('enrollments', fn ($query) => $query->where('school_id', $school->id))
            ->with('profile')->firstOrFail();
        abort_unless($student->profile !== null, 404);

        return response()->json(DB::table('student_login_events')
            ->where('school_id', $school->id)
            ->where('user_id', $student->profile->user_id)
            ->latest('created_at')
            ->limit(100)
            ->get(['id', 'result', 'ip_address', 'user_agent', 'created_at']));
    }
}
