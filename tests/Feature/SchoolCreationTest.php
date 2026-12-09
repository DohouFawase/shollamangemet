<?php

namespace Tests\Feature;

use App\Models\Domain\Schools\Models\School;
use App\Models\Domain\Schools\Models\SchoolMembership;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class SchoolCreationTest extends TestCase
{
    use RefreshDatabase;

    public function test_valid_payload_creates_school_membership_and_school_admin_role(): void
    {
        $owner = User::factory()->create();

        $this->actingAs($owner, 'api')
            ->postJson('/api/v1/schools', [
                'name' => 'North Campus',
                'slug' => 'north-campus',
            ])
            ->assertCreated()
            ->assertJsonPath('name', 'North Campus')
            ->assertJsonPath('slug', 'north-campus');

        $school = School::query()->where('slug', 'north-campus')->firstOrFail();

        $this->assertModelExists($school);
        $this->assertModelExists(SchoolMembership::query()
            ->where('school_id', $school->getKey())
            ->where('user_id', $owner->getKey())
            ->where('status', 'active')
            ->firstOrFail());

        $registrar = app(PermissionRegistrar::class);
        $this->assertNull($registrar->getPermissionsTeamId());
        $registrar->setPermissionsTeamId($school->getKey());
        $owner->unsetRelation('roles')->unsetRelation('permissions');
        $this->assertTrue($owner->hasRole('School Admin'));
        $registrar->setPermissionsTeamId(null);
    }
}
