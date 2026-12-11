<?php

namespace Tests\Feature\University;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class UniversityApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_member_can_create_a_tenant_scoped_faculty(): void
    {
        [$school, $user] = $this->schoolMember();

        $response = $this->actingAs($user, 'api')->postJson('/api/v1/schools/'.$school->getKey().'/university/faculties', [
            'code' => 'SCI', 'name' => 'Sciences', 'school_id' => 'untrusted-tenant-id',
        ]);

        $response->assertCreated()->assertJsonPath('school_id', $school->getKey())->assertJsonPath('code', 'SCI');
        $this->assertDatabaseHas('faculties', ['school_id' => $school->getKey(), 'code' => 'SCI']);
    }

    public function test_faculty_from_another_school_is_hidden(): void
    {
        [$school, $user] = $this->schoolMember();
        $otherSchool = School::create(['name' => 'Other', 'slug' => 'other-university', 'school_type' => 'university']);
        $facultyId = (string) Str::uuid();
        DB::table('faculties')->insert([
            'id' => $facultyId, 'school_id' => $otherSchool->getKey(), 'code' => 'LAW', 'name' => 'Law',
            'status' => 'active', 'created_at' => now(), 'updated_at' => now(),
        ]);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/schools/'.$school->getKey().'/university/faculties/'.$facultyId)
            ->assertNotFound();
    }

    public function test_primary_school_cannot_use_university_routes(): void
    {
        [$school, $user] = $this->schoolMember();
        $school->update(['school_type' => 'primary']);

        $this->actingAs($user, 'api')
            ->getJson('/api/v1/schools/'.$school->getKey().'/university/faculties')
            ->assertNotFound();
    }

    /** @return array{School, User} */
    private function schoolMember(): array
    {
        $school = School::create(['name' => 'University', 'slug' => 'university', 'school_type' => 'university']);
        $user = User::create(['name' => 'Admin', 'email' => 'admin@university.test', 'password' => 'password']);
        SchoolMembership::create(['user_id' => $user->getKey(), 'school_id' => $school->getKey(), 'status' => 'active']);
        app(SchoolRoleRegistry::class)->syncSchoolRoles($school);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->getKey());
        $user->givePermissionTo(['university.manage', 'university.view']);
        $registrar->setPermissionsTeamId(null);

        return [$school, $user];
    }
}
