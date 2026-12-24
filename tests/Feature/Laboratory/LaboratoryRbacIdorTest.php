<?php

namespace Tests\Feature\Laboratory;

use App\Enums\LaboratoryEntryStatus;
use App\Models\Module;

class LaboratoryRbacIdorTest extends LaboratoryTestCase
{
    public function test_laboratory_view_permission_is_required(): void
    {
        $user = $this->userWith([]);
        $entry = $this->entry();

        $this->actingAs($user)->get(route('laboratory.index'))->assertForbidden();
        $this->actingAs($user)->get(route('laboratory.show', $entry))->assertForbidden();
    }

    public function test_laboratory_create_permission_is_required_for_store(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $client = $this->client();

        $this->actingAs($user)
            ->post(route('laboratory.store'), ['client_id' => $client->id])
            ->assertForbidden();
    }

    public function test_laboratory_update_permission_is_required_for_update(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $entry = $this->entry();

        $this->actingAs($user)->put(route('laboratory.update', $entry), ['problem_report' => 'X'])->assertForbidden();
        $this->actingAs($user)->get(route('laboratory.edit', $entry))->assertForbidden();
    }

    public function test_entry_access_is_scoped_by_rbac_not_by_owner(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $entry = $this->entry();

        $this->actingAs($user)->get(route('laboratory.show', $entry))->assertOk();

        // Sin permiso de laboratorio, aunque sea otra persona del mismo búnker → 403.
        $outsider = $this->userWith(['services.view'], 'outsider');
        $this->actingAs($outsider)->get(route('laboratory.show', $entry))->assertForbidden();
    }

    public function test_entry_routes_use_ulid_binding(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $entry = $this->entry();

        $this->actingAs($user)->get(route('laboratory.show', ['entry' => $entry->ulid]))->assertOk();
    }

    public function test_missing_entry_returns_404_via_ulid_binding(): void
    {
        $user = $this->userWith(['laboratory.view']);

        $this->actingAs($user)
            ->get('/laboratory/does-not-exist')
            ->assertNotFound();
    }

    public function test_egress_and_cancel_routes_require_base_update_permission_in_middleware(): void
    {
        $user = $this->userWith(['laboratory.view']);
        $entry = $this->entry(['status' => LaboratoryEntryStatus::InProgress->value]);

        $this->actingAs($user)->post(route('laboratory.egress', $entry), [])->assertForbidden();
        $this->actingAs($user)->patch(route('laboratory.cancel', $entry), ['reason' => 'X'])->assertForbidden();
    }

    public function test_module_must_be_enabled(): void
    {
        // Reconstruye el entorno sin el módulo habilitado.
        Module::where('key', 'laboratory')->update(['enabled' => false]);
        $user = $this->userWith(['laboratory.view']);

        $this->actingAs($user)->get(route('laboratory.index'))->assertForbidden();
    }
}
