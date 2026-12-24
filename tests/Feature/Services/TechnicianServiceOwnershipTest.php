<?php

namespace Tests\Feature\Services;

use App\Enums\ServicePriority;
use App\Enums\ServiceStatus;
use App\Enums\ServiceType;
use App\Models\Service;
use App\Models\User;
use App\Services\ServiceService;

/**
 * Auditoría #10 — Servicios: el técnico (D019) sólo ve/edita sus servicios con
 * asignación vigente y SÓLO puede editar `observations`.
 *
 * - ServicePolicy::view/update exigen ownership para el técnico (anti-IDOR):
 *   ni servicios sin técnico ni servicios de otro técnico.
 * - UpdateServiceRequest rechaza en BACKEND cualquier campo distinto de
 *   `observations` (no se confía en la UI).
 * - super_admin/admin/manager mantienen edición completa y reasignación.
 */
class TechnicianServiceOwnershipTest extends ServiceTestCase
{
    private function fullAccessUser(string $role): User
    {
        return $this->userWith([
            'services.view', 'services.create', 'services.update', 'services.assign',
            'services.close', 'services.cancel', 'appointments.view',
        ], $role);
    }

    /** Técnico: rol technician + especialista vinculado a su usuario (D019). */
    private function technicianUser(): User
    {
        $user = $this->userWith(
            ['services.view', 'services.update', 'services.close'],
            'technician'
        );
        $this->specialist(['user_id' => $user->id]);

        return $user;
    }

    private function assignedService(User $tech, User $actor): Service
    {
        $service = $this->service(['status' => ServiceStatus::Scheduled->value]);

        return app(ServiceService::class)->assign(
            $service,
            $tech->specialists()->firstOrFail(),
            $actor
        );
    }

    private function foreignService(User $actor): Service
    {
        $service = $this->service(['status' => ServiceStatus::Scheduled->value]);

        return app(ServiceService::class)->assign($service, $this->specialist(), $actor);
    }

    // ------------------------------------------------------------------
    // Ownership D019 en ServicePolicy::view / ::update (anti-IDOR)
    // ------------------------------------------------------------------

    public function test_technician_can_view_and_edit_only_his_assigned_service(): void
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $own = $this->assignedService($tech, $admin);

        $this->actingAs($tech)
            ->get(route('services.show', $own))
            ->assertOk()
            ->assertSee($own->number);

        $this->actingAs($tech)
            ->get(route('services.edit', $own))
            ->assertOk()
            ->assertSee('name="observations"', false);
    }

    public function test_technician_is_forbidden_on_unassigned_and_foreign_services(): void
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $unassigned = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $foreign = $this->foreignService($admin);

        foreach ([$unassigned, $foreign] as $service) {
            $this->actingAs($tech)->get(route('services.show', $service))->assertForbidden();
            $this->actingAs($tech)->get(route('services.edit', $service))->assertForbidden();
            $this->actingAs($tech)
                ->put(route('services.update', $service), ['observations' => 'intento'])
                ->assertForbidden();
            $this->actingAs($tech)
                ->patch(route('services.status', $service), ['status' => ServiceStatus::InProgress->value])
                ->assertForbidden();
        }
    }

    public function test_technician_without_linked_specialist_is_forbidden_on_every_service(): void
    {
        $tech = $this->userWith(['services.view', 'services.update'], 'technician');
        $service = $this->service();

        $this->actingAs($tech)->get(route('services.show', $service))->assertForbidden();
        $this->actingAs($tech)->get(route('services.edit', $service))->assertForbidden();
    }

    // ------------------------------------------------------------------
    // UI: el formulario del técnico sólo expone `observations`
    // ------------------------------------------------------------------

    public function test_technician_edit_form_only_exposes_observations(): void
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $own = $this->assignedService($tech, $admin);

        $this->actingAs($tech)
            ->get(route('services.edit', $own))
            ->assertOk()
            ->assertSee('Observaciones')
            ->assertSee('name="observations"', false)
            ->assertDontSee('name="client_id"', false)
            ->assertDontSee('name="priority"', false)
            ->assertDontSee('name="problem_description"', false)
            ->assertDontSee('Equipos afectados');
    }

    // ------------------------------------------------------------------
    // Backend: sólo `observations` se persiste; el resto se RECHAZA
    // ------------------------------------------------------------------

    public function test_technician_update_persists_observations_only(): void
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $own = $this->assignedService($tech, $admin);

        $before = $own->fresh();

        $this->actingAs($tech)
            ->put(route('services.update', $own), ['observations' => 'Cambio de filtro realizado'])
            ->assertRedirect(route('services.show', $own))
            ->assertSessionHas('success');

        $fresh = $own->fresh();
        $this->assertSame('Cambio de filtro realizado', $fresh->observations);
        $this->assertSame($before->client_id, $fresh->client_id);
        $this->assertSame($before->priority->value, $fresh->priority->value);
        $this->assertSame($before->service_type->value, $fresh->service_type->value);
        $this->assertSame($before->problem_description, $fresh->problem_description);
    }

    public function test_technician_update_rejects_every_other_field(): void
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $own = $this->assignedService($tech, $admin);
        $before = $own->fresh();

        $this->actingAs($tech)
            ->put(route('services.update', $own), [
                'observations' => 'ok',
                'client_id' => $this->client()->id,
                'service_type' => ServiceType::Preventive->value,
                'priority' => ServicePriority::Urgent->value,
                'problem_description' => 'editado por el técnico',
                'visit_address' => 'Calle Falsa 123',
                'equipment_ids' => [$this->equipment()->id],
            ])
            ->assertRedirect()
            ->assertSessionHasErrors([
                'client_id',
                'service_type',
                'priority',
                'problem_description',
                'visit_address',
                'equipment_ids',
            ]);

        $fresh = $own->fresh();
        $this->assertSame($before->client_id, $fresh->client_id);
        $this->assertSame($before->priority->value, $fresh->priority->value);
        $this->assertSame($before->problem_description, $fresh->problem_description);
        $this->assertSame('', trim((string) $fresh->visit_address));
        $this->assertSame(0, $fresh->equipment()->count());
    }

    public function test_technician_cannot_reassign_or_assign_services(): void
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $own = $this->assignedService($tech, $admin);
        $candidate = $this->specialist();

        $this->actingAs($tech)
            ->post(route('services.assign', $own), ['specialist_id' => $candidate->id])
            ->assertForbidden();

        $this->actingAs($tech)
            ->post(route('services.reassign', $own), [
                'specialist_id' => $candidate->id,
                'reason' => 'Intento de reasignación',
            ])
            ->assertForbidden();
    }

    public function test_technician_changes_status_of_his_service_but_not_of_a_foreign_one(): void
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $own = $this->assignedService($tech, $admin);
        $foreign = $this->foreignService($admin);

        $this->actingAs($tech)
            ->patch(route('services.status', $own), ['status' => ServiceStatus::InProgress->value])
            ->assertRedirect(route('services.show', $own))
            ->assertSessionHas('success');

        $this->assertSame(
            ServiceStatus::InProgress->value,
            $own->fresh()->status->value
        );

        $this->actingAs($tech)
            ->patch(route('services.status', $foreign), ['status' => ServiceStatus::InProgress->value])
            ->assertForbidden();

        $this->assertSame(
            ServiceStatus::Assigned->value,
            $foreign->fresh()->status->value
        );
    }

    // ------------------------------------------------------------------
    // super_admin / admin / manager: edición completa + reasignación
    // ------------------------------------------------------------------

    public function test_full_access_roles_edit_every_field_and_reassign(): void
    {
        foreach (['super_admin', 'admin', 'manager'] as $role) {
            $user = $this->fullAccessUser($role);
            $service = $this->service(['status' => ServiceStatus::Scheduled->value]);
            $equipment = $this->equipment();
            $first = $this->specialist();
            $second = $this->specialist();

            app(ServiceService::class)->assign($service, $first, $user);

            $this->actingAs($user)
                ->put(route('services.update', $service), [
                    'service_type' => ServiceType::Preventive->value,
                    'priority' => ServicePriority::Urgent->value,
                    'problem_description' => "Problema {$role}",
                    'observations' => "Observaciones {$role}",
                    'equipment_ids' => [$equipment->id],
                ])
                ->assertRedirect(route('services.show', $service))
                ->assertSessionHas('success');

            $fresh = $service->fresh();
            $this->assertSame(ServiceType::Preventive->value, $fresh->service_type->value, "Rol {$role}");
            $this->assertSame(ServicePriority::Urgent->value, $fresh->priority->value, "Rol {$role}");
            $this->assertSame("Problema {$role}", $fresh->problem_description, "Rol {$role}");
            $this->assertSame("Observaciones {$role}", $fresh->observations, "Rol {$role}");
            $this->assertSame([$equipment->id], $fresh->equipment()->pluck('equipment.id')->all(), "Rol {$role}");

            $this->actingAs($user)
                ->post(route('services.reassign', $service), [
                    'specialist_id' => $second->id,
                    'reason' => 'Cambio de turno',
                ])
                ->assertRedirect(route('services.show', $service))
                ->assertSessionHas('success');

            $this->assertSame(
                $second->id,
                $service->fresh()->currentAssignment->specialist_id,
                "Rol {$role}"
            );
        }
    }
}
