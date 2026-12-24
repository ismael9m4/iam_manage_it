<?php

namespace Tests\Feature\Phase1;

use App\Models\Organization;

/**
 * POST-F9 #4: CRUD mínimo de Organizaciones (multiempresa D009/D024).
 * - Permisos: organizations.{view,create,update,delete} (solo admin).
 * - Invariante: como máximo UNA organización activa (Branding).
 * - Destroy protegido: no se elimina organización con usuarios asignados.
 */
class OrganizationCorrectionTest extends Phase1TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['organizations']);
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Empresa Prueba S.A.',
            'trade_name' => 'EP SA',
            'tax_id' => '30-71234567-8',
            'phone' => '+5491100000000',
            'email' => 'empresa@example.com',
            'address_country' => 'AR',
            'active' => false,
        ], $overrides);
    }

    public function test_index_requires_view_permission(): void
    {
        $this->actingAs($this->userWith(['organizations.create']))
            ->get(route('organizations.index'))
            ->assertForbidden();
    }

    public function test_index_renders_organization_list(): void
    {
        Organization::factory()->create(['name' => 'OTRA EMPRESA SA']);
        $user = $this->userWith(['organizations.view']);

        $this->actingAs($user)->get(route('organizations.index'))
            ->assertOk()
            ->assertSee('OTRA EMPRESA SA');
    }

    public function test_worker_roles_cannot_manage_organizations(): void
    {
        $manager = $this->userWith([], 'manager');

        $this->actingAs($manager)->get(route('organizations.index'))->assertForbidden();
        $this->actingAs($manager)->get(route('organizations.create'))->assertForbidden();
        $this->actingAs($manager)->post(route('organizations.store'), $this->payload())->assertForbidden();
    }

    public function test_create_renders_for_create_permission(): void
    {
        $this->actingAs($this->userWith(['organizations.create']))
            ->get(route('organizations.create'))
            ->assertOk()
            ->assertSee('Nueva organización');
    }

    public function test_store_creates_organization_and_audits(): void
    {
        $user = $this->userWith(['organizations.view', 'organizations.create']);

        $this->actingAs($user)
            ->post(route('organizations.store'), $this->payload())
            ->assertRedirect();

        $this->assertDatabaseHas('organizations', ['name' => 'Empresa Prueba S.A.', 'active' => false]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'organizations.organization.created',
            'module' => 'organizations',
            'user_id' => $user->id,
        ]);
    }

    public function test_store_requires_create_permission(): void
    {
        $user = $this->userWith(['organizations.view']);

        $this->actingAs($user)
            ->post(route('organizations.store'), $this->payload())
            ->assertForbidden();
    }

    public function test_store_duplicate_tax_id_is_rejected(): void
    {
        Organization::factory()->create(['tax_id' => '30-71234567-8']);
        $user = $this->userWith(['organizations.view', 'organizations.create']);

        $this->actingAs($user)
            ->post(route('organizations.store'), $this->payload())
            ->assertSessionHasErrors('tax_id');
    }

    public function test_activating_an_organization_deactivates_the_rest(): void
    {
        Organization::factory()->create(['name' => 'A', 'active' => true]);
        Organization::factory()->create(['name' => 'B', 'active' => true]);
        $user = $this->userWith(['organizations.view', 'organizations.create']);

        $this->actingAs($user)
            ->post(route('organizations.store'), $this->payload(['name' => 'C', 'active' => true]))
            ->assertRedirect();

        $this->assertSame(1, Organization::where('active', true)->count());
        $this->assertDatabaseHas('organizations', ['name' => 'C', 'active' => true]);
    }

    public function test_show_renders_for_view_permission(): void
    {
        $org = Organization::factory()->create(['name' => 'Visible SA']);
        $this->actingAs($this->userWith(['organizations.view']))
            ->get(route('organizations.show', $org))
            ->assertOk()
            ->assertSee('Visible SA');
    }

    public function test_update_changes_fields_and_audits(): void
    {
        $user = $this->userWith(['organizations.view', 'organizations.update']);
        $org = Organization::factory()->create(['name' => 'Antigua SA']);

        $this->actingAs($user)
            ->put(route('organizations.update', $org), $this->payload(['name' => 'Nueva SA']))
            ->assertRedirect();

        $this->assertDatabaseHas('organizations', ['id' => $org->id, 'name' => 'Nueva SA']);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'organizations.organization.updated',
            'module' => 'organizations',
            'user_id' => $user->id,
        ]);
    }

    public function test_update_requires_update_permission(): void
    {
        $user = $this->userWith(['organizations.view', 'organizations.create']);
        $org = Organization::factory()->create();

        $this->actingAs($user)
            ->put(route('organizations.update', $org), $this->payload())
            ->assertForbidden();
    }

    public function test_destroy_deletes_organization_without_users(): void
    {
        $user = $this->userWith(['organizations.view', 'organizations.delete']);
        $org = Organization::factory()->create();

        $this->actingAs($user)
            ->delete(route('organizations.destroy', $org))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('organizations', ['id' => $org->id]);
        $this->assertDatabaseHas('audit_logs', [
            'action' => 'organizations.organization.deleted',
            'module' => 'organizations',
            'user_id' => $user->id,
        ]);
    }

    public function test_destroy_blocks_organization_with_users(): void
    {
        $user = $this->userWith(['organizations.view', 'organizations.delete']);

        $this->actingAs($user)
            ->delete(route('organizations.destroy', $user->organization))
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertDatabaseHas('organizations', ['id' => $user->organization_id]);
    }

    public function test_destroy_requires_delete_permission(): void
    {
        $user = $this->userWith(['organizations.view', 'organizations.update']);
        $org = Organization::factory()->create();

        $this->actingAs($user)
            ->delete(route('organizations.destroy', $org))
            ->assertForbidden();
    }
}
