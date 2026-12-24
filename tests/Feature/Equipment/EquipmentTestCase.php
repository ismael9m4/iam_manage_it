<?php

namespace Tests\Feature\Equipment;

use App\Enums\AttributeDataType;
use App\Models\Client;
use App\Models\DocumentSequence;
use App\Models\EquipmentAttributeDefinition;
use App\Models\EquipmentAttributeOption;
use App\Models\EquipmentType;
use App\Models\Module;
use App\Models\Organization;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class EquipmentTestCase extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['equipment']);

        // EquipmentService genera códigos EQ- vía DocumentSequence (D017). RefreshDatabase no
        // corre seeders, así que se garantiza la fila de secuencia EQ.
        DocumentSequence::firstOrCreate(
            ['prefix' => 'EQ'],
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

    protected function equipmentType(): EquipmentType
    {
        return EquipmentType::factory()->create();
    }

    /**
     * Tipo de equipo con un atributo de texto y un atributo enum con opciones.
     */
    protected function equipmentTypeWithAttributes(): EquipmentType
    {
        $type = EquipmentType::factory()->create();

        $size = EquipmentAttributeDefinition::create([
            'equipment_type_id' => $type->id,
            'key' => 'size',
            'label' => 'Tamaño',
            'data_type' => AttributeDataType::String->value,
            'required' => false,
            'sort_order' => 1,
        ]);

        $color = EquipmentAttributeDefinition::create([
            'equipment_type_id' => $type->id,
            'key' => 'color',
            'label' => 'Color',
            'data_type' => AttributeDataType::Enum->value,
            'required' => false,
            'sort_order' => 2,
        ]);

        foreach (['rojo', 'azul'] as $i => $value) {
            EquipmentAttributeOption::create([
                'definition_id' => $color->id,
                'value' => $value,
                'sort_order' => $i + 1,
            ]);
        }

        return $type;
    }
}
