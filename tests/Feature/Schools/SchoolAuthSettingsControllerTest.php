<?php

namespace Tests\Feature\Schools;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SchoolAuthSettingsControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_school_admin_can_update_auth_settings_with_partial_payload(): void
    {
        $school = School::query()->create(['name' => 'West Campus', 'slug' => 'west-campus']);
        $user = User::factory()->create();
        SchoolMembership::query()->create([
            'user_id' => $user->getKey(),
            'school_id' => $school->getKey(),
            'status' => 'active',
        ]);

        app(SchoolRoleRegistry::class)->syncSchoolRoles($school);
        $registrar = app(PermissionRegistrar::class);
        $registrar->setPermissionsTeamId($school->getKey());
        $user->assignRole('School Admin');
        $registrar->setPermissionsTeamId(null);

        $this->actingAs($user, 'api')
            ->patchJson('/api/v1/schools/'.$school->getKey().'/auth-settings', [
                'homework_submissions_enabled' => false,
            ])
            ->assertOk()
            ->assertJsonPath('homework_submissions_enabled', false);

        $this->assertDatabaseHas('school_auth_settings', [
            'school_id' => $school->getKey(),
            'homework_submissions_enabled' => false,
            'student_accounts_enabled' => true,
        ]);
    }
}
