<?php

namespace Tests\Feature;

use Database\Seeders\DemoAuthenticationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationDemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeded_accounts_can_log_in_through_their_authentication_endpoints(): void
    {
        $this->seed(DemoAuthenticationSeeder::class);
        $this->seed(DemoAuthenticationSeeder::class);

        $this->postJson('/api/v1/login', [
            'email' => 'superadmin@demo-school.test',
            'password' => 'SuperAdmin123!',
        ])->assertOk()->assertJsonPath('user.email', 'superadmin@demo-school.test');

        $this->postJson('/api/v1/login', [
            'email' => 'admin@demo-school.test',
            'password' => 'SchoolAdmin123!',
        ])->assertOk()->assertJsonPath('user.email', 'admin@demo-school.test');

        $this->postJson('http://demo-school.localhost/api/v1/student/login', [
            'identifier' => 'DEMO-0001',
            'password' => 'Student123!',
        ])->assertOk()->assertJsonPath('must_change_password', true);

        $this->postJson('http://demo-school.localhost/api/v1/parent/login', [
            'identifier' => 'parent@demo-school.test',
            'password' => 'Parent123!',
        ])->assertOk()->assertJsonPath('user.email', 'parent@demo-school.test');
    }
}
