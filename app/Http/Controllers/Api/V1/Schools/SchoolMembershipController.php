<?php

namespace App\Http\Controllers\Api\V1\Schools;

use App\Http\Controllers\Controller;
use App\Http\Requests\Api\V1\Schools\StoreSchoolMembershipRequest;
use App\Http\Requests\Api\V1\Schools\UpdateSchoolMembershipRequest;
use App\Http\Resources\Api\V1\Schools\SchoolMembershipResource;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

class SchoolMembershipController extends Controller
{
    public function index(School $school): JsonResponse
    {
        $this->authorize('viewAny', SchoolMembership::class);

        return response()->json(SchoolMembershipResource::collection(
            $school->memberships()->with('user')->get(),
        ));
    }

    public function store(StoreSchoolMembershipRequest $request, School $school): JsonResponse
    {
        $this->authorize('create', SchoolMembership::class);
        abort_unless(! $request->has('roles') || $request->user()->can('roles.assign'), 403);

        $user = User::where('email', $request->validated('email'))->firstOrFail();

        $membership = DB::transaction(function () use ($request, $school, $user): SchoolMembership {
            $membership = SchoolMembership::firstOrCreate(
                ['user_id' => $user->getKey(), 'school_id' => $school->getKey()],
                ['status' => 'active', 'joined_at' => now()],
            );

            if ($membership->status !== 'active') {
                $membership->update(['status' => 'active', 'joined_at' => now()]);
            }

            if ($request->has('roles')) {
                $user->unsetRelation('roles')->unsetRelation('permissions');
                $roles = collect($request->validated('roles'))
                    ->map(fn (string $role): Role => Role::findByName($role, 'api'));
                $user->syncRoles($roles);
            }

            return $membership;
        });

        return response()->json(SchoolMembershipResource::make($membership->load('user')), 201);
    }

    public function update(
        UpdateSchoolMembershipRequest $request,
        School $school,
        SchoolMembership $membership,
    ): JsonResponse {
        $this->authorize('update', $membership);
        abort_unless($membership->school_id === $school->getKey(), 404);
        abort_unless(! $request->has('roles') || $request->user()->can('roles.assign'), 403);

        DB::transaction(function () use ($request, $membership): void {
            if ($request->has('roles')) {
                $membership->user->unsetRelation('roles')->unsetRelation('permissions');
                $roles = collect($request->validated('roles'))
                    ->map(fn (string $role): Role => Role::findByName($role, 'api'));
                $membership->user->syncRoles($roles);
            }

            $membership->update($request->safe()->only(['status']));
        });

        return response()->json(SchoolMembershipResource::make($membership->load('user')));
    }

    public function destroy(School $school, SchoolMembership $membership): JsonResponse
    {
        $this->authorize('delete', $membership);
        abort_unless($membership->school_id === $school->getKey(), 404);
        abort_if($membership->user_id === auth('api')->id(), 422, 'The school administrator cannot remove their own membership.');

        DB::transaction(function () use ($membership): void {
            $registrar = app(PermissionRegistrar::class);
            $user = $membership->user;
            $registrar->setPermissionsTeamId($membership->school_id);

            try {
                $user->unsetRelation('roles')->unsetRelation('permissions');
                $user->syncRoles([]);
            } finally {
                $registrar->setPermissionsTeamId(null);
            }

            $membership->delete();
        });

        return response()->json(['message' => 'Membership removed.']);
    }
}
