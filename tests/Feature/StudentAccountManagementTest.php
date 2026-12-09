<?php

namespace Tests\Feature;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StudentAccountManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_can_create_and_suspend_student_account_without_deleting_school_record(): void
    {
        $school = School::create(['name' => 'Academy', 'slug' => 'academy', 'status' => 'active']);
        $admin = $this->createSchoolAdmin($school);

        $response = $this->actingAs($admin, 'api')->postJson("/api/v1/schools/{$school->id}/students", [
            'first_name' => 'Sam',
            'last_name' => 'Learner',
            'email' => 'sam@example.test',
            'student_identifier' => 'sam-100',
        ])->assertCreated();

        $studentId = $response->json('student.id');
        $this->assertDatabaseHas('users', ['email' => 'sam@example.test', 'must_change_password' => true]);
        $this->assertDatabaseHas('school_student_identifiers', [
            'school_id' => $school->id, 'student_id' => $studentId, 'identifier' => 'SAM-100',
        ]);
        $this->assertNotEmpty($response->json('temporary_password'));

        $this->actingAs($admin, 'api')->patchJson("/api/v1/schools/{$school->id}/students/{$studentId}/account-status", [
            'status' => 'suspended',
        ])->assertOk();

        $this->assertDatabaseHas('students', ['id' => $studentId]);
        $this->assertDatabaseHas('enrollments', ['student_id' => $studentId, 'school_id' => $school->id, 'status' => 'suspended']);
        $this->assertDatabaseHas('users', ['email' => 'sam@example.test', 'is_active' => true]);
    }

    public function test_login_methods_and_password_policy_are_isolated_in_school_settings(): void
    {
        $school = School::create(['name' => 'Settings academy', 'slug' => 'settings-academy', 'status' => 'active']);
        $admin = $this->createSchoolAdmin($school);

        $this->actingAs($admin, 'api')->patchJson("/api/v1/schools/{$school->id}/auth-settings", [
            'student_identifier_login_enabled' => false,
            'student_email_login_enabled' => true,
            'temporary_password_change_required' => false,
        ])->assertOk();

        $studentResponse = $this->actingAs($admin, 'api')->postJson("/api/v1/schools/{$school->id}/students", [
            'first_name' => 'Alex',
            'last_name' => 'Config',
            'email' => 'alex-config@example.test',
            'student_identifier' => 'CFG-100',
        ])->assertCreated();
        $this->assertDatabaseHas('users', [
            'id' => $studentResponse->json('student.account.user_id'),
            'must_change_password' => false,
        ]);

        $this->postJson('http://settings-academy.localhost/api/v1/student/login', [
            'identifier' => 'CFG-100', 'password' => $studentResponse->json('temporary_password'),
        ])->assertUnauthorized();
        $this->postJson('http://settings-academy.localhost/api/v1/student/login', [
            'identifier' => 'alex-config@example.test', 'password' => $studentResponse->json('temporary_password'),
        ])->assertOk();
    }

    private function createSchoolAdmin(School $school): User
    {
        $user = User::factory()->create();
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->id);
        app(SchoolRoleRegistry::class)->syncSchoolRoles($school);
        $user->assignRole('School Admin');
        $registrar->setPermissionsTeamId(null);

        SchoolMembership::create([
            'school_id' => $school->id,
            'user_id' => $user->id,
            'status' => 'active',
            'joined_at' => now(),
        ]);

        return $user;
    }
}
