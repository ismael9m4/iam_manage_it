<?php

namespace Tests\Feature\Organization;

use App\Models\Organization;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_organization_can_be_created(): void
    {
        $org = Organization::create([
            'name' => 'Test Organization',
            'trade_name' => 'TestOrg',
            'active' => true,
        ]);

        $this->assertDatabaseHas('organizations', ['name' => 'Test Organization']);
        $this->assertTrue($org->active);
    }

    public function test_organization_exists_in_database(): void
    {
        $org = Organization::create([
            'name' => 'IAM Manage IT',
            'active' => true,
        ]);

        $this->assertDatabaseHas('organizations', ['name' => 'IAM Manage IT']);
    }

    public function test_organization_has_users_relation(): void
    {
        $org = Organization::create([
            'name' => 'Test Org',
            'active' => true,
        ]);

        $user = $org->users()->create([
            'name' => 'Test User',
            'email' => 'user@test.com',
            'password' => bcrypt('password'),
            'active' => true,
        ]);

        $this->assertEquals($org->id, $user->organization_id);
        $this->assertCount(1, $org->users);
    }
}
