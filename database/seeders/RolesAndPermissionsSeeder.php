<?php

namespace Database\Seeders;

use App\Models\Domain\Schools\Models\School;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Database\Seeder;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(SchoolRoleRegistry $roleRegistry): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (School::query()->get() as $school) {
            $roleRegistry->syncSchoolRoles($school);
        }

        $roleRegistry->syncSuperAdminRole();
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
