<?php

namespace Tests\Feature\Services;

use App\Enums\AppointmentStatus;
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
 * Agenda (módulo appointments) — separación Servicios/Agenda.
 * - El listado muestra SÓLO turnos programados (AppointmentStatus::Scheduled):
 *   Realizado/Cancelado/Reprogramado quedan fuera (el reprogramado se reemplaza
 *   por su nuevo turno programado).
 * - Filtro por rango de fechas (Desde/Hasta) sobre la fecha de agendamiento real.
 * - Visibilidad por rol resuelta en BACKEND (AgendaService::agendaQuery).
 * - Nombre visible del módulo: "Agenda" (clave técnica `appointments` intacta).
 */
class AgendaIndexTest extends ServiceTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        (new ModuleSeeder)->run();
    }

    private function admin(): User
    {
        return $this->userWith(['appointments.view', 'appointments.manage'], 'admin');
    }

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

    private function turn(Service $service, string $startsAt, User $creator): Appointment
    {
        return app(AgendaService::class)->schedule($service->id, Carbon::parse($startsAt), null, $creator);
    }

    private function assign(Service $service, Specialist $specialist, User $actor): void
    {
        app(ServiceService::class)->assign($service, $specialist, $actor);
    }

    // ------------------------------------------------------------------
    // Acceso
    // ------------------------------------------------------------------

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('appointments.index'))->assertRedirect(route('login'));
    }

    public function test_user_without_permission_is_forbidden(): void
    {
        $this->actingAs($this->userWith([], 'no-perm'))
            ->get(route('appointments.index'))
            ->assertForbidden();
    }

    // ------------------------------------------------------------------
    // Sólo programados
    // ------------------------------------------------------------------

    public function test_agenda_lists_only_scheduled_turns_excluding_done_and_cancelled(): void
    {
        $admin = $this->admin();

        $scheduled = $this->scheduledService();
        $this->turn($scheduled, '2026-09-15 09:00:00', $admin);

        $cancelled = $this->scheduledService();
        $cancelledAppt = $this->turn($cancelled, '2026-09-15 10:00:00', $admin);
        app(AgendaService::class)->cancel($cancelledAppt, 'Cliente desiste', $admin);

        $done = $this->scheduledService();
        $doneAppt = $this->turn($done, '2026-09-15 11:00:00', $admin);
        app(AgendaService::class)->done($doneAppt, $admin);

        $this->actingAs($admin)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($scheduled->number)
            ->assertDontSee($cancelled->number)
            ->assertDontSee($done->number);
    }

    public function test_rescheduled_turn_is_replaced_by_its_new_scheduled_turn(): void
    {
        $admin = $this->admin();
        $svc = $this->scheduledService();
        $original = $this->turn($svc, '2026-09-15 09:00:00', $admin);

        $new = app(AgendaService::class)->reschedule(
            $original,
            Carbon::parse('2026-09-16 09:00:00'),
            null,
            $admin,
        );

        $listed = app(AgendaService::class)->agendaQuery($admin)->pluck('id')->all();

        $this->assertContains($new->id, $listed, 'El nuevo turno programado debe listarse.');
        $this->assertNotContains($original->id, $listed, 'El turno reprogramado no debe listarse.');
        $this->assertEquals(AppointmentStatus::Rescheduled->value, $original->fresh()->status->value);
    }

    // ------------------------------------------------------------------
    // Filtro por rango de fechas
    // ------------------------------------------------------------------

    public function test_from_filter_keeps_turns_on_or_after_the_date(): void
    {
        $admin = $this->admin();
        $early = $this->scheduledService();
        $this->turn($early, '2026-09-10 09:00:00', $admin);
        $late = $this->scheduledService();
        $this->turn($late, '2026-09-20 09:00:00', $admin);

        $this->actingAs($admin)
            ->get(route('appointments.index', ['from' => '2026-09-15']))
            ->assertOk()
            ->assertSee($late->number)
            ->assertDontSee($early->number);
    }

    public function test_to_filter_keeps_turns_on_or_before_the_date(): void
    {
        $admin = $this->admin();
        $early = $this->scheduledService();
        $this->turn($early, '2026-09-10 09:00:00', $admin);
        $late = $this->scheduledService();
        $this->turn($late, '2026-09-20 09:00:00', $admin);

        $this->actingAs($admin)
            ->get(route('appointments.index', ['to' => '2026-09-15']))
            ->assertOk()
            ->assertSee($early->number)
            ->assertDontSee($late->number);
    }

    public function test_range_filters_bound_inclusive_on_both_ends(): void
    {
        $admin = $this->admin();
        $inside = $this->scheduledService();
        $this->turn($inside, '2026-09-15 09:00:00', $admin);
        $outside = $this->scheduledService();
        $this->turn($outside, '2026-09-30 09:00:00', $admin);

        $this->actingAs($admin)
            ->get(route('appointments.index', ['from' => '2026-09-15', 'to' => '2026-09-15']))
            ->assertOk()
            ->assertSee($inside->number)
            ->assertDontSee($outside->number);
    }

    public function test_from_after_to_shows_validation_error(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('appointments.index', ['from' => '2026-09-20', 'to' => '2026-09-10']))
            ->assertSessionHasErrors('to');
    }

    // ------------------------------------------------------------------
    // Visibilidad por rol
    // ------------------------------------------------------------------

    public function test_admin_sees_every_scheduled_turn_including_unassigned(): void
    {
        $admin = $this->admin();
        $tech = $this->technicianUser();
        $ownSpecialist = $tech->specialists()->firstOrFail();
        $otherSpecialist = $this->specialist();

        $own = $this->scheduledService();
        $foreign = $this->scheduledService();
        $unassigned = $this->scheduledService();

        $this->assign($own, $ownSpecialist, $admin);
        $this->assign($foreign, $otherSpecialist, $admin);

        $this->turn($own, '2026-09-15 09:00:00', $admin);
        $this->turn($foreign, '2026-09-15 10:00:00', $admin);
        $this->turn($unassigned, '2026-09-15 11:00:00', $admin);

        $this->actingAs($admin)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($own->number)
            ->assertSee($foreign->number)
            ->assertSee($unassigned->number);
    }

    public function test_technician_sees_only_his_own_assigned_scheduled_turns(): void
    {
        $admin = $this->admin();
        $tech = $this->technicianUser();
        $ownSpecialist = $tech->specialists()->firstOrFail();
        $otherSpecialist = $this->specialist();

        $own = $this->scheduledService();
        $foreign = $this->scheduledService();
        $unassigned = $this->scheduledService();

        $this->assign($own, $ownSpecialist, $admin);
        $this->assign($foreign, $otherSpecialist, $admin);

        $this->turn($own, '2026-09-15 09:00:00', $admin);
        $this->turn($foreign, '2026-09-15 10:00:00', $admin);
        $this->turn($unassigned, '2026-09-15 11:00:00', $admin);

        $this->actingAs($tech)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($own->number)
            ->assertDontSee($foreign->number)
            ->assertDontSee($unassigned->number);
    }

    public function test_technician_range_filter_never_leaks_foreign_turns(): void
    {
        $admin = $this->admin();
        $tech = $this->technicianUser();
        $ownSpecialist = $tech->specialists()->firstOrFail();

        $own = $this->scheduledService();
        $foreign = $this->scheduledService();
        $this->assign($own, $ownSpecialist, $admin);
        $this->assign($foreign, $this->specialist(), $admin);

        $this->turn($own, '2026-09-15 09:00:00', $admin);
        $this->turn($foreign, '2026-09-15 10:00:00', $admin);

        $this->actingAs($tech)
            ->get(route('appointments.index', ['from' => '2026-09-01', 'to' => '2026-09-30']))
            ->assertOk()
            ->assertSee($own->number)
            ->assertDontSee($foreign->number);
    }

    // ------------------------------------------------------------------
    // Nombre visible del módulo
    // ------------------------------------------------------------------

    public function test_module_visible_name_is_agenda_without_changing_the_key(): void
    {
        $module = Module::query()->where('key', 'appointments')->firstOrFail();

        $this->assertSame('appointments', $module->key);
        $this->assertSame('Agenda', $module->name);
        $this->assertDatabaseHas('modules', ['key' => 'appointments', 'name' => 'Agenda']);
    }

    public function test_full_access_header_shows_agenda_title(): void
    {
        $this->actingAs($this->admin())
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee('Agenda — Todos los servicios');
    }
}
