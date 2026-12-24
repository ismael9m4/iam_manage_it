<?php

namespace Tests\Feature\Phase1;

use App\Models\Client;
use App\Models\Equipment;
use App\Models\Service;
use App\Services\ServiceService;

/**
 * POST-F9 #7+#8: coherencia de propietario de equipos en servicios.
 * - El equipo afectado debe pertenecer al cliente del servicio o no tener propietario.
 * - Validación por fila en Store/UpdateServiceRequest + guard del servicio (defensa).
 * - Vista: filtro de equipos por cliente (Alpine) + equipos sin propietario.
 */
class ServiceEquipmentCorrectionTest extends Phase1TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['services', 'equipment']);
    }

    private function payload(int $clientId, array $equipmentIds, array $overrides = []): array
    {
        return array_merge([
            'client_id' => $clientId,
            'service_type' => 'corrective',
            'priority' => 'normal',
            'requested_at' => now()->format('Y-m-d\TH:i'),
            'problem_description' => 'Problema de prueba',
            'equipment_ids' => $equipmentIds,
        ], $overrides);
    }

    public function test_store_accepts_equipment_of_selected_client(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->forClient($client)->create();
        $user = $this->userWith(['services.view', 'services.create']);

        $this->actingAs($user)
            ->post(route('services.store'), $this->payload((int) $client->id, [$equipment->id]))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_store_accepts_equipment_without_owner(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create();
        $this->assertNull($equipment->owner_client_id);
        $user = $this->userWith(['services.view', 'services.create']);

        $this->actingAs($user)
            ->post(route('services.store'), $this->payload((int) $client->id, [$equipment->id]))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_store_rejects_equipment_of_another_client(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $equipmentB = Equipment::factory()->forClient($clientB)->create();
        $user = $this->userWith(['services.view', 'services.create']);

        $this->actingAs($user)
            ->post(route('services.store'), $this->payload((int) $clientA->id, [$equipmentB->id]))
            ->assertSessionHasErrors('equipment_ids.0');

        $this->assertDatabaseMissing('services', ['client_id' => $clientA->id]);
    }

    public function test_store_accepts_string_client_id_from_http(): void
    {
        // El HTTP siempre entrega client_id como string; debe resolver igual.
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->forClient($client)->create();
        $user = $this->userWith(['services.view', 'services.create']);

        $this->actingAs($user)
            ->post(route('services.store'), $this->payload($client->id, [$equipment->id], ['client_id' => (string) $client->id]))
            ->assertRedirect()
            ->assertSessionHas('success');
    }

    public function test_update_rejects_equipment_of_another_client(): void
    {
        $client = Client::factory()->create();
        $other = Client::factory()->create();
        $equipment = Equipment::factory()->forClient($other)->create();
        $service = Service::factory()->create(['client_id' => $client->id]);

        $user = $this->userWith(['services.view', 'services.update']);

        $this->actingAs($user)
            ->put(route('services.update', $service), [
                'equipment_ids' => [$equipment->id],
            ])
            ->assertSessionHasErrors('equipment_ids.0');
    }

    public function test_service_layer_guards_ownership(): void
    {
        $clientA = Client::factory()->create();
        $clientB = Client::factory()->create();
        $equipmentB = Equipment::factory()->forClient($clientB)->create();
        $user = $this->userWith(['services.view', 'services.create']);

        $this->expectException(\LogicException::class);

        app(ServiceService::class)->create([
            'client_id' => $clientA->id,
            'service_type' => 'corrective',
        ], [$equipmentB->id], $user);
    }

    public function test_service_layer_allows_unowned_equipment(): void
    {
        $client = Client::factory()->create();
        $equipment = Equipment::factory()->create();
        $user = $this->userWith(['services.view', 'services.create']);

        $service = app(ServiceService::class)->create([
            'client_id' => $client->id,
            'service_type' => 'corrective',
        ], [$equipment->id], $user);

        $this->assertDatabaseHas('service_equipment', [
            'service_id' => $service->id,
            'equipment_id' => $equipment->id,
        ]);
    }
}
