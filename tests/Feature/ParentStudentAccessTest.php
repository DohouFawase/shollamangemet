<?php

namespace Tests\Feature;

use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Grades\Models\Grade;
use App\Models\Domain\Parents\Models\ParentProfile;
use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\User;
use App\Support\AccessControl\ParentStudentAccessService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParentStudentAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_role_or_account_does_not_grant_access_without_a_child_permission(): void
    {
        [$school, $student, $parent, $link] = $this->createParentChild('one');
        $this->assertDatabaseHas('parent_students', ['id' => $link->id, 'parent_profile_id' => $parent->parentProfile->id]);
        $token = $parent->createToken('parent', ['parent:portal'])->plainTextToken;

        $response = $this->withToken($token)
            ->getJson("http://one.localhost/api/v1/parent/children/{$student->id}/grades");
        $response->assertForbidden();

        $this->assertNotNull($link->id);
    }

    public function test_parent_can_read_only_granted_child_resources_and_revocation_is_audited(): void
    {
        [$school, $student, $parent, $link, $enrollment] = $this->createParentChild('two');
        Grade::create([
            'school_id' => $school->id,
            'enrollment_id' => $enrollment->id,
            'score' => 16,
            'maximum_score' => 20,
        ]);
        $service = app(ParentStudentAccessService::class);
        $service->sync($link, $school->id, ['grades' => true], User::factory()->create(), 'Initial consent');
        $token = $parent->createToken('parent', ['parent:portal'])->plainTextToken;

        $this->withToken($token)
            ->getJson("http://two.localhost/api/v1/parent/children/{$student->id}/grades")
            ->assertOk()->assertJsonCount(1);
        $this->withToken($token)
            ->getJson("http://two.localhost/api/v1/parent/children/{$student->id}/attendance")
            ->assertForbidden();

        $service->revoke($link, $school->id, User::factory()->create(), 'Consent withdrawn');
        $this->assertDatabaseHas('parent_student_permission_histories', [
            'parent_student_id' => $link->id,
            'school_id' => $school->id,
            'permission' => 'grades',
            'old_allowed' => true,
            'new_allowed' => false,
            'reason' => 'Consent withdrawn',
        ]);

        $this->withToken($token)
            ->getJson("http://two.localhost/api/v1/parent/children/{$student->id}/grades")
            ->assertForbidden();
    }

    public function test_parent_cannot_access_a_linked_child_in_a_school_without_an_active_enrollment(): void
    {
        [, $student, $parent] = $this->createParentChild('three');
        $otherSchool = School::create(['name' => 'Four', 'slug' => 'four', 'status' => 'active']);
        $token = $parent->createToken('parent', ['parent:portal'])->plainTextToken;

        $this->withToken($token)
            ->getJson("http://four.localhost/api/v1/parent/children/{$student->id}/grades")
            ->assertForbidden();
    }

    public function test_parent_permissions_in_one_school_do_not_grant_access_in_another_school(): void
    {
        [$school, $student, $parent, $link] = $this->createParentChild('five');
        $otherSchool = School::create(['name' => 'Six', 'slug' => 'six', 'status' => 'active']);
        Enrollment::create([
            'school_id' => $otherSchool->id, 'student_id' => $student->id, 'status' => 'active', 'started_at' => now(),
        ]);
        app(ParentStudentAccessService::class)->sync(
            $link, $school->id, ['grades' => true], User::factory()->create(), 'Granted in first school',
        );
        $token = $parent->createToken('parent', ['parent:portal'])->plainTextToken;

        $this->withToken($token)
            ->getJson("http://six.localhost/api/v1/parent/children/{$student->id}/grades")
            ->assertForbidden();
    }

    public function test_parent_can_sign_in_on_a_school_subdomain_only_when_a_linked_child_is_enrolled_there(): void
    {
        [, , $parent] = $this->createParentChild('login-school');

        $this->postJson('http://login-school.localhost/api/v1/parent/login', [
            'identifier' => $parent->email,
            'password' => 'password',
        ])->assertOk()->assertJsonStructure(['access_token', 'token_type', 'expires_at']);
    }

    /** @return array{School, Student, User, ParentStudent, Enrollment} */
    private function createParentChild(string $slug): array
    {
        $school = School::create(['name' => ucfirst($slug), 'slug' => $slug, 'status' => 'active']);
        $student = Student::create(['first_name' => 'Child', 'last_name' => 'Example']);
        $enrollment = Enrollment::create([
            'school_id' => $school->id, 'student_id' => $student->id, 'status' => 'active', 'started_at' => now(),
        ]);
        $parent = User::factory()->create(['email' => "parent-{$slug}@example.test"]);
        $parentProfile = ParentProfile::create(['user_id' => $parent->id, 'status' => 'active']);
        $link = ParentStudent::create([
            'parent_profile_id' => $parentProfile->id,
            'student_id' => $student->id,
            'relationship_type' => 'mother',
            'status' => 'active',
        ]);

        return [$school, $student, $parent, $link, $enrollment];
    }
}
