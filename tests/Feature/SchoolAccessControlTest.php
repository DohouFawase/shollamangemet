<?php

namespace Tests\Feature;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SchoolAccessControlTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_user_gets_different_roles_in_each_school(): void
    {
        $firstSchool = School::create(['name' => 'First', 'slug' => 'first']);
        $secondSchool = School::create(['name' => 'Second', 'slug' => 'second']);
        $user = User::create([
            'name' => 'Teacher Parent',
            'email' => 'multi-role@example.test',
            'password' => 'password',
        ]);

        $registry = app(SchoolRoleRegistry::class);
        $registry->syncSchoolRoles($firstSchool);
        $registry->syncSchoolRoles($secondSchool);
        $registrar = app(PermissionRegistrar::class);

        $registrar->setPermissionsTeamId($firstSchool->getKey());
        $user->assignRole('Teacher');
        $user->unsetRelation('roles')->unsetRelation('permissions');

        $this->assertTrue($user->can('grades.record'));
        $this->assertFalse($user->hasRole('Parent'));

        $registrar->setPermissionsTeamId($secondSchool->getKey());
        $user->unsetRelation('roles')->unsetRelation('permissions');
        $user->assignRole('Parent');
        $user->unsetRelation('roles')->unsetRelation('permissions');

        $this->assertTrue($user->can('children.grades.view'));
        $this->assertFalse($user->can('grades.record'));

        $registrar->setPermissionsTeamId(null);
        $user->unsetRelation('roles')->unsetRelation('permissions');
    }

    public function test_school_role_permissions_are_valid_and_do_not_use_wildcards(): void
    {
        $catalogue = config('school.permissions');

        foreach (config('school.school_roles') as $permissions) {
            $this->assertNotContains('*', $permissions);
            $this->assertEmpty(array_diff($permissions, $catalogue));
        }

        $this->assertContains('School Admin', config('school.roles_with_all_school_permissions'));
    }

    public function test_a_member_cannot_access_another_schools_membership_endpoint(): void
    {
        $memberSchool = School::create(['name' => 'Member school', 'slug' => 'member-school']);
        $otherSchool = School::create(['name' => 'Other school', 'slug' => 'other-school']);
        $user = User::create([
            'name' => 'School member',
            'email' => 'member@example.test',
            'password' => 'password',
        ]);

        SchoolMembership::create([
            'user_id' => $user->getKey(),
            'school_id' => $memberSchool->getKey(),
            'status' => 'active',
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/schools/'.$otherSchool->getKey().'/memberships')
            ->assertForbidden();
    }
}
