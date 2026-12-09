<?php

namespace App\Http\Controllers\Api\V1\Parents;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Parents\StoreParentStudentRequest;
use App\Http\Requests\Api\V1\Parents\UpdateParentStudentRequest;
use App\Http\Resources\Api\V1\Parents\ParentStudentResource;
use App\Models\Domain\Parents\Models\ParentProfile;
use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\Role;
use App\Models\User;
use App\Support\AccessControl\ParentStudentAccessService;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ParentStudentController extends Controller
{
    public function index(School $school): JsonResponse
    {
        $this->authorize('viewAny', ParentStudent::class);

        $links = ParentStudent::query()
            ->whereHas('student.enrollments', fn ($query) => $query
                ->where('school_id', $school->getKey())->where('status', 'active'))
            ->with(['student', 'permissions' => fn ($query) => $query->where('school_id', $school->getKey())])
            ->get();

        return response()->json(ParentStudentResource::collection($links));
    }

    public function store(
        StoreParentStudentRequest $request,
        School $school,
        ParentStudentAccessService $access,
        SchoolRoleRegistry $roleRegistry,
    ): JsonResponse {
        $data = $request->validated();
        $student = Student::query()->findOrFail($data['student_id']);
        $this->authorize('create', [ParentStudent::class, $student]);
        abort_unless($student->enrollments()->where('school_id', $school->getKey())->where('status', 'active')->exists(), 404);

        $parent = User::query()->findOrFail($data['parent_user_id']);
        $link = DB::transaction(function () use ($parent, $student, $school, $data, $request, $access, $roleRegistry): ParentStudent {
            $parentProfile = ParentProfile::query()->firstOrCreate(
                ['user_id' => $parent->getKey()], ['status' => 'active'],
            );
            abort_unless($parentProfile->status === 'active', 422, 'The parent account is inactive.');

            $link = ParentStudent::query()->firstOrCreate(
                ['parent_profile_id' => $parentProfile->getKey(), 'student_id' => $student->getKey()],
                [
                    'relationship_type' => $data['relationship_type'],
                    'relationship_details' => $data['relationship_details'] ?? null,
                    'is_primary_contact' => $data['is_primary_contact'] ?? false,
                    'status' => 'active',
                    'created_by_user_id' => $request->user('api')->getKey(),
                ],
            );
            abort_unless($link->status === 'active', 409, 'This parent-child relationship has been revoked.');
            $link->update([
                'relationship_type' => $data['relationship_type'],
                'relationship_details' => $data['relationship_details'] ?? null,
            ]);
            if ($data['is_primary_contact'] ?? false) {
                ParentStudent::query()->where('student_id', $student->getKey())->where('id', '!=', $link->getKey())->update(['is_primary_contact' => false]);
                $link->update(['is_primary_contact' => true]);
            }

            $access->sync($link, $school->getKey(), $data['permissions'] ?? [], $request->user('api'), $data['reason'] ?? null);
            $roleRegistry->syncSchoolRoles($school);
            $parent->unsetRelation('roles')->unsetRelation('permissions');
            $parent->assignRole(Role::findByName('Parent', 'api'));

            return $link;
        });

        return response()->json(ParentStudentResource::make($link->load([
            'student', 'permissions' => fn ($query) => $query->where('school_id', $school->getKey()),
        ])), 201);
    }

    public function update(
        UpdateParentStudentRequest $request,
        School $school,
        string $linkId,
        ParentStudentAccessService $access,
    ): JsonResponse {
        $link = ParentStudent::query()->with('student')->findOrFail($linkId);
        $this->authorize('update', $link);
        abort_unless($link->student?->enrollments()->where('school_id', $school->getKey())->where('status', 'active')->exists(), 404);

        $data = $request->validated();
        DB::transaction(function () use ($data, $link, $school, $request, $access): void {
            $link->update(collect($data)->only(['relationship_type', 'relationship_details'])->all());
            if (array_key_exists('is_primary_contact', $data)) {
                if ($data['is_primary_contact']) {
                    ParentStudent::query()->where('student_id', $link->student_id)->where('id', '!=', $link->getKey())->update(['is_primary_contact' => false]);
                }
                $link->update(['is_primary_contact' => $data['is_primary_contact']]);
            }
            $access->sync($link, $school->getKey(), $data['permissions'] ?? [], $request->user('api'), $data['reason'] ?? null);
        });

        return response()->json(ParentStudentResource::make($link->refresh()->load([
            'student', 'permissions' => fn ($query) => $query->where('school_id', $school->getKey()),
        ])));
    }

    public function destroy(Request $request, School $school, string $linkId, ParentStudentAccessService $access): JsonResponse
    {
        $link = ParentStudent::query()->with('student')->findOrFail($linkId);
        $this->authorize('delete', $link);
        abort_unless($link->student?->enrollments()->where('school_id', $school->getKey())->where('status', 'active')->exists(), 404);
        $access->revoke($link, $school->getKey(), $request->user('api'));

        return response()->json(['message' => 'Parent access in this school was revoked.']);
    }

    public function history(School $school, string $linkId): JsonResponse
    {
        $link = ParentStudent::query()->with('student')->findOrFail($linkId);
        $this->authorize('viewHistory', $link);
        abort_unless($link->student?->enrollments()->where('school_id', $school->getKey())->where('status', 'active')->exists(), 404);

        return response()->json($link->permissionHistory()->where('school_id', $school->getKey())->latest('created_at')->get());
    }
}
