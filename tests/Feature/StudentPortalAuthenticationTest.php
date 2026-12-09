<?php

namespace Tests\Feature;

use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Students\Models\StudentIdentifier;
use App\Models\Domain\Students\Models\StudentProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StudentPortalAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_sign_in_with_school_identifier_or_email(): void
    {
        [$school, $student, $user] = $this->createStudent('north', 'AB-100');

        $identifierResponse = $this->postJson('http://north.localhost/api/v1/student/login', [
            'identifier' => 'ab-100', 'password' => 'initial-password',
        ])->assertOk()->assertJsonPath('user.id', $user->id);
        $identifierResponse->assertJsonStructure(['access_token', 'token_type', 'expires_at']);

        $this->postJson('http://north.localhost/api/v1/student/login', [
            'identifier' => $user->email, 'password' => 'initial-password',
        ])->assertOk()->assertJsonPath('user.id', $user->id);
    }

    public function test_suspended_student_account_cannot_sign_in(): void
    {
        [$school, $student, $user] = $this->createStudent('south', 'ST-200');
        $user->forceFill(['is_active' => false])->save();

        $this->postJson('http://south.localhost/api/v1/student/login', [
            'identifier' => 'ST-200', 'password' => 'initial-password',
        ])->assertUnauthorized();
    }

    public function test_temporary_password_must_be_changed_before_student_portal_access(): void
    {
        [, , $user] = $this->createStudent('east', 'E-300', ['must_change_password' => true]);
        $login = $this->postJson('http://east.localhost/api/v1/student/login', [
            'identifier' => 'E-300', 'password' => 'initial-password',
        ])->assertOk()->assertJsonPath('must_change_password', true);
        $token = $login->json('access_token');

        $this->withToken($token)->getJson('http://east.localhost/api/v1/student/profile')->assertForbidden();
        $this->withToken($token)->putJson('http://east.localhost/api/v1/student/password', [
            'password' => 'NewPassword2026', 'password_confirmation' => 'NewPassword2026',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword2026', $user->fresh()->password));
        $this->withToken($token)->getJson('http://east.localhost/api/v1/student/profile')->assertOk();
    }

    public function test_student_portal_isolated_to_active_school_enrollment_and_keeps_account_between_schools(): void
    {
        [$firstSchool, $student, $user] = $this->createStudent('first', 'F-400');
        $secondSchool = School::create(['name' => 'Second', 'slug' => 'second', 'status' => 'active']);
        Enrollment::create([
            'school_id' => $secondSchool->id, 'student_id' => $student->id, 'status' => 'active', 'started_at' => now(),
        ]);
        StudentIdentifier::create([
            'school_id' => $secondSchool->id, 'student_id' => $student->id, 'identifier' => 'S-401', 'is_active' => true,
        ]);

        $login = $this->postJson('http://first.localhost/api/v1/student/login', [
            'identifier' => 'F-400', 'password' => 'initial-password',
        ])->assertOk();
        $token = $login->json('access_token');

        $this->withToken($token)->getJson('http://second.localhost/api/v1/student/profile')->assertOk()->assertJsonPath('id', $student->id);

        $this->postJson('http://second.localhost/api/v1/student/login', [
            'identifier' => 'F-400', 'password' => 'initial-password',
        ])->assertUnauthorized();
        $this->assertSame($user->id, $student->profile()->value('user_id'));
    }

    public function test_student_can_revoke_current_session(): void
    {
        $this->createStudent('west', 'W-500');
        $login = $this->postJson('http://west.localhost/api/v1/student/login', [
            'identifier' => 'W-500', 'password' => 'initial-password',
        ])->assertOk();
        $token = $login->json('access_token');

        $this->withToken($token)->postJson('http://west.localhost/api/v1/student/logout')->assertOk();
        $this->assertDatabaseMissing('personal_access_tokens', ['token' => hash('sha256', explode('|', $token, 2)[1])]);
        Auth::forgetGuards();
        $this->withToken($token)->getJson('http://west.localhost/api/v1/student/profile')->assertUnauthorized();
    }

    /** @return array{School, Student, User} */
    private function createStudent(string $slug, string $identifier, array $userAttributes = []): array
    {
        $school = School::create(['name' => ucfirst($slug), 'slug' => $slug, 'status' => 'active']);
        $student = Student::create(['first_name' => 'Alex', 'last_name' => 'Student']);
        $user = User::create(array_merge([
            'name' => 'Alex Student',
            'email' => "{$slug}@example.test",
            'password' => 'initial-password',
            'email_verified_at' => now(),
            'is_active' => true,
            'must_change_password' => false,
        ], $userAttributes));
        StudentProfile::create(['user_id' => $user->id, 'student_id' => $student->id, 'status' => 'active']);
        Enrollment::create(['school_id' => $school->id, 'student_id' => $student->id, 'status' => 'active', 'started_at' => now()]);
        StudentIdentifier::create(['school_id' => $school->id, 'student_id' => $student->id, 'identifier' => $identifier, 'is_active' => true]);

        return [$school, $student, $user];
    }
}
