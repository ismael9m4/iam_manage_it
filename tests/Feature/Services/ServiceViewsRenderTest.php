<?php

namespace Tests\Feature\Services;

use App\Enums\ServiceStatus;
use App\Services\AgendaService;
use App\Services\ServiceService;
use Carbon\Carbon;

/**
 * Humo de vistas: cada vista de Fase 4 debe renderizarse sin errores (captura N+1,
 * variables faltantes, rutas inexistentes) cuando el usuario tiene los permisos.
 */
class ServiceViewsRenderTest extends ServiceTestCase
{
    public function test_specialists_index_and_show_render(): void
    {
        $user = $this->userWith(['specialists.view']);
        $specialist = $this->specialist(['first_name' => 'Juan', 'last_name' => 'Pérez']);

        $this->actingAs($user)->get(route('specialists.index'))->assertOk()->assertSee('Juan');
        $this->actingAs($user)->get(route('specialists.show', $specialist))->assertOk()->assertSee('Pérez');
    }

    public function test_specialists_create_and_edit_render(): void
    {
        $user = $this->userWith(['specialists.create', 'specialists.update']);
        $specialist = $this->specialist();

        $this->actingAs($user)->get(route('specialists.create'))->assertOk();
        $this->actingAs($user)->get(route('specialists.edit', $specialist))->assertOk();
    }

    public function test_appointments_index_and_create_render(): void
    {
        $user = $this->userWith(['appointments.view', 'appointments.create', 'appointments.update']);
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        app(AgendaService::class)->schedule($svc->id, Carbon::parse('2026-09-15 10:00:00'), null, $user);

        $this->actingAs($user)->get(route('appointments.index'))->assertOk();
        $this->actingAs($user)->get(route('appointments.create'))->assertOk();
    }

    public function test_services_index_and_show_render_with_equipment_and_assignment(): void
    {
        $user = $this->userWith(['services.view']);
        $client = $this->client();
        $equipment = $this->equipment($client);
        $svc = $this->service(['number' => 'OS-0000001', 'status' => ServiceStatus::Assigned->value, 'client_id' => $client->id]);
        $svc->equipment()->attach($equipment->id);

        $specialist = $this->specialist(['first_name' => 'Laura', 'last_name' => 'Gómez']);
        app(ServiceService::class)->assign($svc->fresh(), $specialist, $user);

        $this->actingAs($user)->get(route('services.index'))->assertOk()->assertSee('OS-0000001');
        $this->actingAs($user)->get(route('services.show', $svc))->assertOk()->assertSee('Gómez');
    }

    public function test_services_create_and_edit_render(): void
    {
        $user = $this->userWith(['services.create', 'services.update']);
        $client = $this->client();
        $svc = $this->service(['client_id' => $client->id]);

        $this->actingAs($user)->get(route('services.create'))->assertOk();
        $this->actingAs($user)->get(route('services.edit', $svc))->assertOk();
    }
}
