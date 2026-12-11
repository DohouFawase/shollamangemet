<?php

namespace App\Application\Actions\Schools;

use App\Application\DTOs\Schools\CreateSchoolData;
use App\Models\Domain\Schools\Models\School;
use App\Models\User;
use App\Repositories\Contracts\Schools\SchoolRepositoryInterface;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

final readonly class CreateSchoolAction
{
    public function __construct(
        private SchoolRepositoryInterface $schools,
        private SchoolRoleRegistry $roleRegistry,
        private PermissionRegistrar $permissionRegistrar,
    ) {}

    public function handle(CreateSchoolData $data, User $owner): School
    {
        return DB::transaction(function () use ($data, $owner): School {
            $school = $this->schools->create([
                'name' => $data->name,
                'slug' => $data->slug,
                'school_type' => $data->schoolType,
            ]);

            $this->schools->createMembership([
                'user_id' => $owner->getKey(),
                'school_id' => $school->getKey(),
                'status' => 'active',
                'joined_at' => now(),
            ]);

            $previousTeamId = $this->permissionRegistrar->getPermissionsTeamId();
            $this->permissionRegistrar->setPermissionsTeamId($school->getKey());

            try {
                $this->roleRegistry->syncSchoolRoles($school);
                $owner->unsetRelation('roles')->unsetRelation('permissions');
                $owner->assignRole('School Admin');
            } finally {
                $this->permissionRegistrar->setPermissionsTeamId($previousTeamId);
            }

            return $school;
        });
    }
}
