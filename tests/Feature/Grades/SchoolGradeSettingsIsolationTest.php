<?php

namespace Tests\Feature\Grades;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use App\Support\AccessControl\SchoolRoleRegistry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SchoolGradeSettingsIsolationTest extends TestCase
{
    use RefreshDatabase;

    public function test_grading_configuration_is_isolated_between_schools(): void
    {
        $firstSchool = School::query()->create(['name' => 'Collège A', 'slug' => 'college-a']);
        $secondSchool = School::query()->create(['name' => 'Lycée B', 'slug' => 'lycee-b']);
        $firstAdmin = User::factory()->create();
        $secondAdmin = User::factory()->create();
        $registry = app(SchoolRoleRegistry::class);
        $registrar = app(PermissionRegistrar::class);

        foreach ([[$firstSchool, $firstAdmin], [$secondSchool, $secondAdmin]] as [$school, $admin]) {
            SchoolMembership::query()->create(['school_id' => $school->getKey(), 'user_id' => $admin->getKey(), 'status' => 'active']);
            $registry->syncSchoolRoles($school);
            $registrar->setPermissionsTeamId($school->getKey());
            $admin->assignRole('School Admin');
            $admin->unsetRelation('roles')->unsetRelation('permissions');
        }
        $registrar->setPermissionsTeamId(null);

        $this->actingAs($firstAdmin, 'api')->patchJson('/api/v1/schools/'.$firstSchool->getKey().'/grade-settings', [
            'regime' => 'semestrial',
            'default_maximum_score' => 40,
            'grading_rules' => ['reference_scale' => 20, 'method' => 'grouped'],
        ])->assertOk()->assertJsonPath('regime', 'semestrial');

        $this->actingAs($secondAdmin, 'api')->getJson('/api/v1/schools/'.$secondSchool->getKey().'/grade-settings')
            ->assertOk()->assertJsonPath('regime', 'trimestrial')->assertJsonPath('default_maximum_score', '20.00');

        $this->assertDatabaseHas('school_grade_settings', ['school_id' => $firstSchool->getKey(), 'regime' => 'semestrial']);
        $this->assertDatabaseMissing('school_grade_settings', ['school_id' => $secondSchool->getKey(), 'regime' => 'semestrial']);
    }
}
