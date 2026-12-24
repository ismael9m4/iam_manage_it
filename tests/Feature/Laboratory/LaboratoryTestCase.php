<?php

namespace Tests\Feature\Laboratory;

use App\Enums\EquipmentStatus;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\Equipment;
use App\Models\EquipmentType;
use App\Models\LaboratoryEntry;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\Specialist;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

abstract class LaboratoryTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['laboratory']);

        // LaboratoryEntryService genera números LAB- vía DocumentSequence (D017).
        DocumentSequence::firstOrCreate(
            ['prefix' => 'LAB'],
            ['next_number' => 1]
        );
    }

    protected function enableModules(array $keys): void
    {
        foreach ($keys as $index => $key) {
            Module::firstOrCreate(
                ['key' => $key],
                ['name' => ucfirst($key), 'enabled' => true, 'sort_order' => $index + 1]
            );
        }
    }

    protected function userWith(array $permissions, string $roleName = 'operator'): User
    {
        $org = Organization::firstOrCreate(
            ['tax_id' => '20-12345678-9'],
            ['name' => 'Test Org', 'active' => true]
        );

        $role = Role::firstOrCreate(['name' => $roleName], ['description' => "Role {$roleName}"]);

        foreach ($permissions as $permissionName) {
            $permission = Permission::firstOrCreate(['name' => $permissionName]);
            $role->permissions()->syncWithoutDetaching($permission->id);
        }

        $user = User::create([
            'organization_id' => $org->id,
            'name' => 'Test User',
            'email' => $roleName.uniqid().'@example.com',
            'password' => 'password',
            'active' => true,
        ]);
        $user->roles()->attach($role);

        return $user;
    }

    protected function client(): Client
    {
        return Client::factory()->create();
    }

    protected function specialist(): Specialist
    {
        return Specialist::factory()->create();
    }

    protected function equipment(?Client $owner = null, string $status = EquipmentStatus::Active->value): Equipment
    {
        // Slug único por tipo: la factory de Fase 1 elige entre 6 nombres y colisiona en tests
        // que crean más de un tipo (flake pre-existente documentado de PlanCrudTest).
        $typeName = 'Tipo '.Str::uuid()->toString();
        $type = EquipmentType::factory()->create(['name' => $typeName, 'slug' => Str::slug($typeName)]);

        return Equipment::factory()->create([
            'equipment_type_id' => $type->id,
            'owner_client_id' => $owner?->id,
            'status' => $status,
        ]);
    }

    protected function entry(array $overrides = []): LaboratoryEntry
    {
        return LaboratoryEntry::factory()->create($overrides);
    }

    protected function createEntryViaHttp(User $user, array $payload): LaboratoryEntry
    {
        $response = $this->actingAs($user)->post(route('laboratory.store'), $payload);
        $response->assertRedirect();

        return LaboratoryEntry::latest('id')->first();
    }
}
