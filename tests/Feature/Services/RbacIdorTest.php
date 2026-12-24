<?php

namespace Tests\Feature\Services;

use App\Enums\ServiceStatus;
use App\Services\AgendaService;
use Carbon\Carbon;

class RbacIdorTest extends ServiceTestCase
{
    public function test_services_view_permission_is_required(): void
    {
        $user = $this->userWith([]);
        $svc = $this->service();

        $this->actingAs($user)->get(route('services.index'))->assertForbidden();
        $this->actingAs($user)->get(route('services.show', $svc))->assertForbidden();
    }

    public function test_services_create_permission_is_required_for_store(): void
    {
        $user = $this->userWith(['services.view']);
        $client = $this->client();

        $this->actingAs($user)
            ->post(route('services.store'), ['client_id' => $client->id])
            ->assertForbidden();
    }

    public function test_services_update_required_for_update(): void
    {
        $user = $this->userWith(['services.view']);
        $svc = $this->service();

        $this->actingAs($user)
            ->put(route('services.update', $svc), ['problem_description' => 'X'])
            ->assertForbidden();

        $this->actingAs($user)
            ->patch(route('services.schedule', $svc), ['scheduled_date' => now()->toDateString()])
            ->assertForbidden();
    }

    public function test_specialists_require_specialists_permissions(): void
    {
        $user = $this->userWith(['services.view']);
        $specialist = $this->specialist();

        $this->actingAs($user)->get(route('specialists.index'))->assertForbidden();
        $this->actingAs($user)->get(route('specialists.show', $specialist))->assertForbidden();
        $this->actingAs($user)->get(route('specialists.create'))->assertForbidden();
        $this->actingAs($user)->get(route('specialists.edit', $specialist))->assertForbidden();

        $allowed = $this->userWith(['specialists.view']);
        $this->actingAs($allowed)->get(route('specialists.index'))->assertOk();
        $this->actingAs($allowed)->get(route('specialists.show', $specialist))->assertOk();
    }

    public function test_appointments_require_appointments_permissions(): void
    {
        $user = $this->userWith(['services.view'], 'viewer');
        $svc = $this->service();
        $creator = $this->userWith(['appointments.create'], 'creator');
        $appt = app(AgendaService::class)->schedule($svc->id, Carbon::parse('2026-09-15 10:00:00'), null, $creator);

        $this->actingAs($user)->get(route('appointments.index'))->assertForbidden();
        $this->actingAs($user)->get(route('appointments.create'))->assertForbidden();
    }

    public function test_service_access_is_scoped_by_rbac_not_by_resource_owner(): void
    {
        // Single-tenant V1 (D009): un usuario CON services.view puede ver cualquier servicio.
        // El alcance se resuelve vía RBAC (Policy), no por dueño de registro (no hay
        // organization_id por servicio). Sin el permiso → 403 (test_user_without_permission).
        $user = $this->userWith(['services.view']);
        $svc = $this->service();

        $this->actingAs($user)->get(route('services.show', $svc))->assertOk();

        // Un usuario SIN el permiso no puede leerlo (Forbidden via Policy).
        $outsider = $this->userWith(['appointments.view'], 'outsider');
        $this->actingAs($outsider)->get(route('services.show', $svc))->assertForbidden();
    }

    public function test_service_removed_returns_404_via_ulid_route_binding(): void
    {
        $user = $this->userWith(['services.view']);

        $this->actingAs($user)
            ->get('/services/does-not-exist')
            ->assertNotFound();
    }

    public function test_service_routes_use_ulid_binding(): void
    {
        $user = $this->userWith(['services.view']);
        $svc = $this->service();

        $this->actingAs($user)
            ->get(route('services.show', ['service' => $svc->ulid]))
            ->assertOk();
    }

    public function test_state_action_permissions_are_enforced_in_middleware(): void
    {
        // assign exige services.assign en el middleware (rutas services/assign).
        $assigner = $this->userWith(['services.update']);
        $specialist = $this->specialist();
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);

        $this->actingAs($assigner)
            ->post(route('services.assign', $svc), ['specialist_id' => $specialist->id])
            ->assertForbidden();
    }
}
