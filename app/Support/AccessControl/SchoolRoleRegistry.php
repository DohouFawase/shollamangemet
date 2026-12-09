<?php

namespace App\Support\AccessControl;

use App\Models\Domain\Schools\Models\School;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Spatie\Permission\PermissionRegistrar;

class SchoolRoleRegistry
{
    public function syncSchoolRoles(School $school): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($school->getKey());

        try {
            $permissions = collect(config('school.permissions'))
                ->map(fn (string $name): Permission => Permission::findOrCreate($name, 'api'));
            $rolesWithAllPermissions = config('school.roles_with_all_school_permissions', []);

            foreach (config('school.school_roles') as $roleName => $rolePermissions) {
                $role = Role::findOrCreate($roleName, 'api');
                $role->syncPermissions(in_array($roleName, $rolesWithAllPermissions, true)
                    ? $permissions
                    : $permissions->whereIn('name', $rolePermissions));
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }

    public function syncSuperAdminRole(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId(null);

        try {
            $permissions = collect(array_merge(
                config('school.permissions'),
                config('school.platform_permissions'),
            ))
                ->map(fn (string $name): Permission => Permission::findOrCreate($name, 'api'));
            $role = Role::findOrCreate(config('school.super_admin_role'), 'api');
            $role->syncPermissions($permissions);

            $email = config('school.super_admin_email');
            $user = $email === null ? null : User::where('email', $email)->first();

            if ($user !== null && ! $user->isSuperAdmin()) {
                $user->unsetRelation('roles')->unsetRelation('permissions');
                $user->assignRole($role);
            }
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
        }
    }
}
