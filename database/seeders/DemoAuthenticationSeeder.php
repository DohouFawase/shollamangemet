<?php

namespace Database\Seeders;

use App\Models\Domain\Enrollments\Models\Enrollment;
use App\Models\Domain\Parents\Models\ParentProfile;
use App\Models\Domain\Parents\Models\ParentStudent;
use App\Models\Domain\Parents\Models\ParentStudentPermission;
use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolAuthSettings;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\Domain\Students\Models\Student;
use App\Models\Domain\Students\Models\StudentIdentifier;
use App\Models\Domain\Students\Models\StudentProfile;
use App\Models\Role;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class DemoAuthenticationSeeder extends Seeder
{
    public function run(SchoolRoleRegistry $roleRegistry): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new RuntimeException('Demo authentication accounts can only be seeded in local or testing environments.');
        }

        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId(null);

        $school = School::query()->updateOrCreate(
            ['slug' => 'demo-school'],
            ['name' => 'Demo School', 'status' => 'active'],
        );

        $roleRegistry->syncSchoolRoles($school);
        $roleRegistry->syncSuperAdminRole();

        $superAdmin = $this->user('superadmin@demo-school.test', 'Demo Super Admin', 'SuperAdmin123!');
        $schoolAdmin = $this->user('admin@demo-school.test', 'Demo School Admin', 'SchoolAdmin123!');
        $studentUser = $this->user('student@demo-school.test', 'Demo Student', 'Student123!', true);
        $parentUser = $this->user('parent@demo-school.test', 'Demo Parent', 'Parent123!');

        $this->assignRole($superAdmin, 'Super Admin', null, $registrar);

        SchoolMembership::query()->updateOrCreate(
            ['school_id' => $school->getKey(), 'user_id' => $schoolAdmin->getKey()],
            ['status' => 'active', 'joined_at' => now()],
        );
        $this->assignRole($schoolAdmin, 'School Admin', $school->getKey(), $registrar);

        SchoolAuthSettings::query()->updateOrCreate(
            ['school_id' => $school->getKey()],
            [
                'student_identifier_login_enabled' => true,
                'student_email_login_enabled' => true,
                'student_accounts_enabled' => true,
                'temporary_password_change_required' => true,
                'homework_submissions_enabled' => true,
            ],
        );

        $studentProfile = StudentProfile::query()->where('user_id', $studentUser->getKey())->first();
        $student = $studentProfile?->student ?? new Student;
        $student->fill([
            'first_name' => 'Demo',
            'last_name' => 'Student',
            'date_of_birth' => '2010-05-15',
        ])->save();

        StudentProfile::query()->updateOrCreate(
            ['user_id' => $studentUser->getKey()],
            ['student_id' => $student->getKey(), 'status' => 'active'],
        );
        StudentIdentifier::query()->updateOrCreate(
            ['school_id' => $school->getKey(), 'identifier' => 'DEMO-0001'],
            ['student_id' => $student->getKey(), 'is_active' => true],
        );

        Enrollment::query()->updateOrCreate(
            [
                'school_id' => $school->getKey(),
                'student_id' => $student->getKey(),
                'academic_year_id' => null,
            ],
            ['status' => 'active', 'started_at' => now()],
        );
        $this->assignRole($studentUser, 'Student', $school->getKey(), $registrar);

        $parentProfile = ParentProfile::query()->updateOrCreate(
            ['user_id' => $parentUser->getKey()],
            ['status' => 'active'],
        );
        $parentStudent = ParentStudent::query()->updateOrCreate(
            ['parent_profile_id' => $parentProfile->getKey(), 'student_id' => $student->getKey()],
            [
                'relationship_type' => 'parent',
                'relationship_details' => 'Demo parent account',
                'status' => 'active',
                'created_by_user_id' => $schoolAdmin->getKey(),
            ],
        );

        foreach (['grades', 'bulletins', 'attendance', 'finance', 'homework', 'documents'] as $permission) {
            ParentStudentPermission::query()->updateOrCreate(
                [
                    'parent_student_id' => $parentStudent->getKey(),
                    'school_id' => $school->getKey(),
                    'permission' => $permission,
                ],
                ['allowed' => true, 'updated_by_user_id' => $schoolAdmin->getKey()],
            );
        }

        $this->assignRole($parentUser, 'Parent', $school->getKey(), $registrar);

        $this->command?->info('Demo authentication accounts seeded for demo-school:');
        $this->command?->line('  Super Admin: superadmin@demo-school.test / SuperAdmin123!');
        $this->command?->line('  School Admin: admin@demo-school.test / SchoolAdmin123!');
        $this->command?->line('  Student: DEMO-0001 / Student123!');
        $this->command?->line('  Parent: parent@demo-school.test / Parent123!');
    }

    private function user(string $email, string $name, string $password, bool $mustChangePassword = false): User
    {
        return User::query()->updateOrCreate(
            ['email' => $email],
            [
                'name' => $name,
                'password' => $password,
                'email_verified_at' => now(),
                'is_active' => true,
                'must_change_password' => $mustChangePassword,
            ],
        );
    }

    private function assignRole(User $user, string $roleName, ?string $schoolId, PermissionRegistrar $registrar): void
    {
        $previousTeamId = $registrar->getPermissionsTeamId();
        $registrar->setPermissionsTeamId($schoolId);

        try {
            $user->unsetRelation('roles')->unsetRelation('permissions');
            $user->syncRoles([Role::findByName($roleName, 'api')]);
        } finally {
            $registrar->setPermissionsTeamId($previousTeamId);
            $user->unsetRelation('roles')->unsetRelation('permissions');
        }
    }
}
