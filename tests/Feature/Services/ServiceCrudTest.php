<?php

namespace Tests\Feature\Services;

use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;

class ServiceCrudTest extends ServiceTestCase
{
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('services.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $user = $this->userWith([]);

        $this->actingAs($user)->get(route('services.index'))->assertForbidden();
    }

    public function test_index_lists_services_and_searches(): void
    {
        $user = $this->userWith(['services.view']);
        $svc = $this->service(['number' => 'OS-0000001']);
        $this->service(['number' => 'OS-0000002', 'status' => ServiceStatus::Cancelled->value]);

        $this->actingAs($user)->get(route('services.index'))
            ->assertOk()
            ->assertSee('OS-0000001')
            ->assertSee('OS-0000002');

        $this->actingAs($user)->get(route('services.index', ['q' => '0000001']))
            ->assertOk()
            ->assertSee('OS-0000001')
            ->assertDontSee('OS-0000002');
    }

    public function test_index_filters_by_status(): void
    {
        $user = $this->userWith(['services.view']);
        $this->service(['number' => 'OS-0000001']);
        $this->service(['number' => 'OS-0000002', 'status' => ServiceStatus::Finished->value, 'summary_for_history' => 'ok']);

        $this->actingAs($user)
            ->get(route('services.index', ['status' => ServiceStatus::Pending->value]))
            ->assertOk()
            ->assertSee('OS-0000001')
            ->assertDontSee('OS-0000002');
    }

    public function test_create_requires_permission(): void
    {
        $user = $this->userWith(['services.view']);

        $this->actingAs($user)->get(route('services.create'))->assertForbidden();
    }

    public function test_store_creates_service_with_os_number_and_status_pending(): void
    {
        $user = $this->userWith(['services.create']);
        $client = $this->client();
        $equipment = $this->equipment($client);

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'equipment_ids' => [$equipment->id],
            'service_type' => 'corrective',
            'priority' => ServicePriority::Normal->value,
            'problem_description' => 'No enciende',
            'visit_address' => 'Av. Siempre Viva 123',
        ]);

        $this->assertNotNull($service->number);
        $this->assertStringStartsWith('OS-', $service->number);
        $this->assertEquals(ServiceStatus::Pending->value, $service->status->value);
        $this->assertTrue($service->equipment()->where('equipment.id', $equipment->id)->exists());

        // Utiliza la secuencia de documentos (D017) de forma atómica sin repetir.
        $second = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'problem_description' => 'Otro problema',
        ]);
        $this->assertNotEquals($service->number, $second->number);
    }

    public function test_store_rejects_equipment_not_owned_by_client(): void
    {
        $user = $this->userWith(['services.create']);
        $client = $this->client();
        $otherOwner = $this->client();
        $equipment = $this->equipment($otherOwner);

        // POST-F9 #7+#8: rechazo por fila (validation), no flash del servicio.
        $this->actingAs($user)
            ->post(route('services.store'), [
                'client_id' => $client->id,
                'equipment_ids' => [$equipment->id],
            ])
            ->assertSessionHasErrors('equipment_ids.0');
    }

    public function test_store_requires_client(): void
    {
        $user = $this->userWith(['services.create']);

        $this->actingAs($user)
            ->post(route('services.store'), [])
            ->assertSessionHasErrors('client_id');
    }

    public function test_show_displays_service(): void
    {
        $user = $this->userWith(['services.view']);
        $client = $this->client();
        $service = $this->service(['number' => 'OS-0000001', 'client_id' => $client->id]);

        $this->actingAs($user)
            ->get(route('services.show', $service))
            ->assertOk()
            ->assertSee('OS-0000001');
    }

    public function test_edit_and_update_modify_service(): void
    {
        $user = $this->userWith(['services.update']);
        $service = $this->service(['problem_description' => 'Original']);

        $this->actingAs($user)->get(route('services.edit', $service))->assertOk();

        $this->actingAs($user)
            ->put(route('services.update', $service), [
                'problem_description' => 'Actualizado',
                'diagnosis' => 'Falla la placa',
                'work_performed' => 'Reemplazo de placa',
                'time_spent_minutes' => 45,
            ])
            ->assertRedirect(route('services.show', $service));

        $this->assertEquals('Actualizado', $service->fresh()->problem_description);
        $this->assertEquals('Falla la placa', $service->fresh()->diagnosis);
    }

    public function test_terminal_service_cannot_be_updated(): void
    {
        $user = $this->userWith(['services.update']);
        $service = $this->service([
            'status' => ServiceStatus::Finished->value,
            'summary_for_history' => 'ok',
        ]);

        $this->actingAs($user)
            ->put(route('services.update', $service), ['problem_description' => 'X'])
            ->assertSessionHas('error');
    }
}
