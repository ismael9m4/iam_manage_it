<?php

namespace Tests\Feature\Services;

use App\Enums\ServiceStatus;
use App\Models\Appointment;
use App\Models\Module;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\ServiceService;
use Carbon\Carbon;
use Database\Seeders\ModuleSeeder;

/**
 * Auditoría #10 — "Agenda" (módulo appointments):
 * - el nombre VISIBLE del módulo es "Agenda"; la clave técnica `appointments`
 *   (rutas, permisos, relaciones) no cambia.
 * - Encabezado de appointments/index según rol: "Todos los servicios" para
 *   super-admin/admin/manager vs "Mis servicios asignados" para el técnico.
 * - Visibilidad en BACKEND (AgendaService::visibleQuery + Policy):
 *   super-admin/admin/manager = TODOS los servicios de la agenda;
 *   técnico = SOLO servicios con asignación vigente (D019) a un especialista
 *   vinculado a su usuario (specialists.user_id), nunca servicios sin técnico
 *   ni servicios de otro técnico.
 */
class MiAgendaTest extends ServiceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Renombra el label visible appointments -> "Agenda" (clave intacta).
        (new ModuleSeeder)->run();
    }

    // ------------------------------------------------------------------
    // Helpers
    // ------------------------------------------------------------------

    private function fullAccessUser(string $role): User
    {
        return $this->userWith(['appointments.view', 'appointments.manage'], $role);
    }

    /** Técnico: rol technician + especialista vinculado a su usuario (D019). */
    private function technicianUser(): User
    {
        $user = $this->userWith(['appointments.view', 'appointments.update'], 'technician');
        $this->specialist(['user_id' => $user->id]);

        return $user;
    }

    private function scheduledService(): Service
    {
        return $this->service(['status' => ServiceStatus::Scheduled->value]);
    }

    private function assign(Service $service, Specialist $specialist, User $actor): Service
    {
        return app(ServiceService::class)->assign($service, $specialist, $actor);
    }

    private function turn(Service $service, string $startsAt, User $creator): Appointment
    {
        return app(AgendaService::class)->schedule($service->id, Carbon::parse($startsAt), null, $creator);
    }

    /** @return array<int, int> */
    private function visibleIds(User $user): array
    {
        return app(AgendaService::class)->visibleQuery($user)->pluck('id')->all();
    }

    /**
     * Escenario base: servicio asignado al técnico, servicio asignado a OTRO
     * técnico y servicio SIN técnico, cada uno con un turno.
     *
     * @return array{tech: User, own: Service, unassigned: Service, foreign: Service, ownAppt: Appointment, unassignedAppt: Appointment, foreignAppt: Appointment}
     */
    private function scenario(): array
    {
        $admin = $this->fullAccessUser('admin');
        $tech = $this->technicianUser();
        $creator = $this->userWith([], 'agenda-creator');

        $ownSpecialist = $tech->specialists()->firstOrFail();
        $otherSpecialist = $this->specialist();

        $own = $this->scheduledService();
        $unassigned = $this->scheduledService();
        $foreign = $this->scheduledService();

        $this->assign($own, $ownSpecialist, $admin);
        $this->assign($foreign, $otherSpecialist, $admin);

        return [
            'tech' => $tech,
            'own' => $own,
            'unassigned' => $unassigned,
            'foreign' => $foreign,
            'ownAppt' => $this->turn($own, '2026-09-15 09:00:00', $creator),
            'unassignedAppt' => $this->turn($unassigned, '2026-09-15 10:00:00', $creator),
            'foreignAppt' => $this->turn($foreign, '2026-09-15 11:00:00', $creator),
        ];
    }

    // ------------------------------------------------------------------
    // 1. Nombre visible "Agenda" (clave técnica intacta)
    // ------------------------------------------------------------------

    public function test_module_visible_name_is_agenda_without_changing_the_key(): void
    {
        $module = Module::query()->where('key', 'appointments')->firstOrFail();

        $this->assertSame('appointments', $module->key);
        $this->assertSame('Agenda', $module->name);
        $this->assertDatabaseHas('modules', ['key' => 'appointments', 'name' => 'Agenda']);
    }

    public function test_sidebar_renders_agenda_for_every_role(): void
    {
        foreach ([
            ['appointments.view', 'appointments.manage'],
            ['appointments.view'],
        ] as $permissions) {
            $user = $this->userWith($permissions, 'sidebar-'.uniqid());

            $this->actingAs($user)
                ->get(route('appointments.index'))
                ->assertOk()
                ->assertSee('Agenda');
        }
    }

    // ------------------------------------------------------------------
    // 2. Encabezado de appointments/index según rol
    // ------------------------------------------------------------------

    public function test_full_access_roles_header_shows_all_services(): void
    {
        foreach (['super_admin', 'admin', 'manager'] as $role) {
            $user = $this->userWith(['appointments.view', 'appointments.manage'], $role);

            $this->actingAs($user)
                ->get(route('appointments.index'))
                ->assertOk()
                ->assertSee('Agenda — Todos los servicios')
                ->assertDontSee('Mis servicios asignados');
        }
    }

    public function test_technician_header_shows_assigned_services_only(): void
    {
        $tech = $this->technicianUser();

        $this->actingAs($tech)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee('Agenda — Mis servicios asignados')
            ->assertDontSee('Todos los servicios');
    }

    // ------------------------------------------------------------------
    // 3. Visibilidad: super-admin/admin/manager = todos los servicios
    // ------------------------------------------------------------------

    public function test_full_access_roles_see_every_service_of_the_agenda(): void
    {
        $scenario = $this->scenario();
        $all = [$scenario['ownAppt']->id, $scenario['unassignedAppt']->id, $scenario['foreignAppt']->id];

        foreach (['super_admin', 'admin', 'manager'] as $role) {
            $user = $this->userWith(['appointments.view', 'appointments.manage'], $role);

            $visible = $this->visibleIds($user);
            foreach ($all as $appointmentId) {
                $this->assertContains($appointmentId, $visible, "El rol {$role} debe ver todos los servicios.");
            }

            $this->actingAs($user)
                ->get(route('appointments.index'))
                ->assertOk()
                ->assertSee($scenario['own']->number)
                ->assertSee($scenario['unassigned']->number)
                ->assertSee($scenario['foreign']->number);
        }
    }

    // ------------------------------------------------------------------
    // 4. Visibilidad: técnico = SOLO sus servicios asignados (D019)
    // ------------------------------------------------------------------

    public function test_technician_sees_only_services_assigned_to_him(): void
    {
        $scenario = $this->scenario();
        $tech = $scenario['tech'];

        $visible = $this->visibleIds($tech);
        $this->assertContains($scenario['ownAppt']->id, $visible);
        $this->assertNotContains($scenario['unassignedAppt']->id, $visible, 'El técnico no ve servicios sin técnico.');
        $this->assertNotContains($scenario['foreignAppt']->id, $visible, 'El técnico no ve servicios de otro técnico.');

        $this->actingAs($tech)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($scenario['own']->number)
            ->assertDontSee($scenario['unassigned']->number)
            ->assertDontSee($scenario['foreign']->number);
    }

    public function test_technician_does_not_see_appointments_he_created_on_foreign_services(): void
    {
        $admin = $this->fullAccessUser('admin');
        $creator = $this->userWith([], 'agenda-creator');
        $tech = $this->technicianUser();

        $ownSpecialist = $tech->specialists()->firstOrFail();
        $own = $this->scheduledService();
        $foreign = $this->scheduledService();
        $unassigned = $this->scheduledService();

        $this->assign($own, $ownSpecialist, $admin);
        $this->assign($foreign, $this->specialist(), $admin);

        $ownAppt = $this->turn($own, '2026-09-15 09:00:00', $creator);
        // El técnico CREA turnos sobre servicios ajenos/sin técnico...
        $foreignAppt = $this->turn($foreign, '2026-09-15 09:00:00', $tech);
        $unassignedAppt = $this->turn($unassigned, '2026-09-15 09:00:00', $tech);

        // ...pero su rol de técnico sólo le da ownership D019: no los ve.
        $visible = $this->visibleIds($tech);

        $this->assertNotContains($foreignAppt->id, $visible);
        $this->assertNotContains($unassignedAppt->id, $visible);
        $this->assertContains($ownAppt->id, $visible);

        $this->actingAs($tech)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($own->number)
            ->assertDontSee($foreign->number)
            ->assertDontSee($unassigned->number);
    }

    public function test_technician_without_linked_specialist_sees_no_service(): void
    {
        $scenario = $this->scenario();
        // Rol technician SIN especialista vinculado: no hay ownership posible (D019).
        $tech = $this->userWith(['appointments.view'], 'technician');

        $this->assertSame([], $this->visibleIds($tech));

        $this->actingAs($tech)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertDontSee($scenario['own']->number)
            ->assertDontSee($scenario['foreign']->number);
    }

    public function test_technician_cannot_manage_foreign_appointment_idor(): void
    {
        $scenario = $this->scenario();

        $this->actingAs($scenario['tech'])
            ->patch(route('appointments.cancel', $scenario['foreignAppt']), ['reason' => 'IDOR'])
            ->assertForbidden();

        $this->assertFalse(
            app(AgendaService::class)->canSee($scenario['tech'], $scenario['foreignAppt'])
        );
    }

    public function test_assignment_reassignment_restores_and_removes_technician_visibility(): void
    {
        $scenario = $this->scenario();
        $tech = $scenario['tech'];
        $admin = $this->fullAccessUser('admin');
        $newSpecialist = $this->specialist();

        $this->assertContains($scenario['ownAppt']->id, $this->visibleIds($tech));

        // Reasignación (D019): la asignación vigente deja de ser del técnico.
        app(ServiceService::class)->reassign($scenario['own'], $newSpecialist, $admin, 'Cambio de turno');

        $this->assertNotContains($scenario['ownAppt']->id, $this->visibleIds($tech));

        // Y el nuevo técnico vinculado pasa a verlo.
        $replacement = $this->userWith(['appointments.view'], 'technician');
        $newSpecialist->update(['user_id' => $replacement->id]);

        $this->assertContains($scenario['ownAppt']->id, $this->visibleIds($replacement));
    }
}
