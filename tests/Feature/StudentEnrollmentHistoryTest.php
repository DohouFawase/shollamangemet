<?php

namespace Tests\Feature;

use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Students\Models\StudentIdentifier;
use App\Models\Domain\Students\Models\StudentProfile;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class StudentEnrollmentHistoryTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_keeps_one_account_while_enrollments_change_across_schools(): void
    {
        $first = School::create(['name' => 'First', 'slug' => 'history-first', 'status' => 'active']);
        $second = School::create(['name' => 'Second', 'slug' => 'history-second', 'status' => 'active']);
        $student = Student::create(['first_name' => 'Taylor', 'last_name' => 'Learner']);
        $user = User::factory()->create(['email' => 'taylor@example.test']);
        StudentProfile::create(['user_id' => $user->id, 'student_id' => $student->id, 'status' => 'active']);
        $oldEnrollment = Enrollment::create([
            'school_id' => $first->id, 'student_id' => $student->id, 'status' => 'active', 'started_at' => now(),
        ]);
        StudentIdentifier::create([
            'school_id' => $first->id, 'student_id' => $student->id, 'identifier' => 'OLD-900', 'is_active' => true,
        ]);
        $firstAdmin = $this->schoolAdmin($first, 'first-admin@example.test');
        $secondAdmin = $this->schoolAdmin($second, 'second-admin@example.test');

        $enrollment = $this->actingAs($secondAdmin, 'api')->postJson("/api/v1/schools/{$second->id}/enrollments", [
            'student_id' => $student->id,
            'student_identifier' => 'NEW-901',
        ])->assertCreated()->json();
        $this->postJson("/api/v1/schools/{$second->id}/enrollments/{$enrollment['id']}/validate")->assertOk();

        $this->assertSame(1, $student->profile()->count());
        $this->assertSame(2, Enrollment::query()->where('student_id', $student->id)->count());
        $this->postJson('http://history-second.localhost/api/v1/student/login', [
            'identifier' => 'NEW-901', 'password' => 'password',
        ])->assertOk()->assertJsonPath('user.id', $user->id);

        $this->actingAs($firstAdmin, 'api')->postJson("/api/v1/schools/{$first->id}/enrollments/{$oldEnrollment->id}/transfer", [
            'destination_school' => $second->name,
            'reason' => 'Transfert vers un autre établissement.',
        ])->assertOk();

        $this->postJson('http://history-first.localhost/api/v1/student/login', [
            'identifier' => 'OLD-900', 'password' => 'password',
        ])->assertUnauthorized();
        $this->assertDatabaseHas('enrollments', ['id' => $oldEnrollment->id, 'status' => 'transferred']);
        $this->assertDatabaseHas('users', ['id' => $user->id]);
    }

    private function schoolAdmin(School $school, string $email): User
    {
        $user = User::factory()->create(['email' => $email]);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->id);
        app(SchoolRoleRegistry::class)->syncSchoolRoles($school);
        $user->assignRole('School Admin');
        $registrar->setPermissionsTeamId(null);
        SchoolMembership::create([
            'school_id' => $school->id, 'user_id' => $user->id, 'status' => 'active', 'joined_at' => now(),
        ]);

        return $user;
    }
}
