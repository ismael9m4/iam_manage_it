<?php

namespace Tests\Feature\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Models\AgendaVisibilityGrant;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Service;
use App\Models\Specialist;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\ServiceService;
use Carbon\Carbon;

/**
 * F9-E — Visibilidad de agenda (PHASE-9-DESIGN-REVIEW §9).
 * Reglas: admin/manager = agenda global; usuario normal = SOLO su agenda (especialista
 * vigente + sus creaciones); delegación SIEMPRE explícita vía agenda_visibility_grants.
 * El filtro vive en el service/Policy (nunca solo en la UI) -> ante IDOR.
 *
 * Auditoría #10 ("Mi Agenda"): la rama del TÉCNICO es estricta — sólo servicios con
 * asignación vigente (D019) a sus especialistas; ni servicios sin técnico, ni de otro
 * técnico, ni siquiera sus propias creaciones sobre servicios ajenos. Ver MiAgendaTest.
 */
class AgendaVisibilityTest extends ServiceTestCase
{
    private function creator(): User
    {
        return $this->userWith([], 'creator-'.uniqid());
    }

    /** Especialista vinculado a un usuario del sistema (specialists.user_id 0..1). */
    private function specialistUser(): User
    {
        $user = $this->userWith(['appointments.view', 'appointments.update'], 'technician-agenda');
        $this->specialist(['user_id' => $user->id]);

        return $user;
    }

    private function assignSpecialist(Service $service, Specialist $specialist, User $actor): void
    {
        app(ServiceService::class)->assign($service, $specialist, $actor);
    }

    private function scheduleOn(Service $service, int $index): Appointment
    {
        return app(AgendaService::class)->schedule(
            $service->id,
            Carbon::parse("2026-09-15 09:0{$index}:00"),
            null,
            $this->creator(),
        );
    }

    private function visibleIds(User $user): array
    {
        return app(AgendaService::class)->visibleQuery($user)->pluck('id')->all();
    }

    public function test_user_without_appointments_permission_gets_403(): void
    {
        $user = $this->userWith([], 'no-perm');

        $this->actingAs($user)->get(route('appointments.index'))->assertForbidden();
    }

    public function test_specialist_sees_only_own_agenda(): void
    {
        $tech = $this->specialistUser();
        $specialist = $tech->specialists()->first();
        $ownSvc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $otherSvc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($ownSvc, $specialist, $tech);
        $this->assignSpecialist($otherSvc, $this->specialist(), $tech);

        $ownAppt = $this->scheduleOn($ownSvc, 0);
        $otherAppt = $this->scheduleOn($otherSvc, 1);

        $this->assertContains($ownAppt->id, $this->visibleIds($tech));
        $this->assertNotContains($otherAppt->id, $this->visibleIds($tech));

        $this->actingAs($tech)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($ownSvc->number)
            ->assertDontSee($otherSvc->number);
    }

    public function test_user_with_view_but_no_ownership_sees_only_own_creations(): void
    {
        $secretary = $this->userWith(['appointments.view'], 'secretary');
        $specialist = $this->specialist();
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($svc, $specialist, $this->creator());

        $own = app(AgendaService::class)->schedule($svc->id, Carbon::parse('2026-09-15 11:00:00'), null, $secretary);
        $foreign = $this->scheduleOn($svc, 1);

        $this->assertContains($own->id, $this->visibleIds($secretary));
        $this->assertNotContains($foreign->id, $this->visibleIds($secretary));

        // No debe poder ver el turno ajeno del especialista al que la secretaría le calendrizó.
        $this->assertFalse(app(AgendaService::class)->canSee($secretary, $foreign));
    }

    public function test_admin_manage_sees_global_agenda(): void
    {
        $admin = $this->userWith(['appointments.manage', 'appointments.view'], 'admin');
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($svc, $this->specialist(), $admin);

        $appt = $this->scheduleOn($svc, 0);

        $this->assertTrue(app(AgendaService::class)->canSee($admin, $appt));
        $this->assertContains($appt->id, $this->visibleIds($admin));

        $this->actingAs($admin)->get(route('appointments.index'))->assertOk()->assertSee($svc->number);
    }

    public function test_grant_gives_explicit_visibility_and_revoke_removes_it(): void
    {
        $admin = $this->userWith(['appointments.manage'], 'admin');
        $tech = $this->specialistUser();
        $specialist = $tech->specialists()->first();
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($svc, $specialist, $tech);
        $appt = $this->scheduleOn($svc, 0);

        $delegated = $this->userWith(['appointments.view'], 'delegated');
        $this->assertFalse(app(AgendaService::class)->canSee($delegated, $appt));

        $grant = app(AgendaService::class)->grantAgenda($tech, $delegated, $admin);

        $this->assertTrue(app(AgendaService::class)->canSee($delegated, $appt));
        $this->assertContains($appt->id, $this->visibleIds($delegated));

        $this->actingAs($delegated)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($svc->number);

        app(AgendaService::class)->revokeGrant($grant, $admin);

        $this->assertFalse(app(AgendaService::class)->canSee($delegated, $appt));
        $this->assertNotContains($appt->id, $this->visibleIds($delegated));
    }

    public function test_granted_user_with_update_permission_can_manage_delegated_agenda(): void
    {
        $admin = $this->userWith(['appointments.manage'], 'admin');
        $tech = $this->specialistUser();
        $specialist = $tech->specialists()->first();
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($svc, $specialist, $tech);
        $appt = $this->scheduleOn($svc, 0);

        $delegated = $this->userWith(['appointments.view', 'appointments.update'], 'delegated-op');
        app(AgendaService::class)->grantAgenda($tech, $delegated, $admin);

        $this->actingAs($delegated)
            ->patch(route('appointments.cancel', $appt), ['reason' => 'Delegado cancela'])
            ->assertRedirect(route('appointments.index'));

        $this->assertEquals(AppointmentStatus::Cancelled->value, $appt->fresh()->status->value);
    }

    public function test_other_specialist_cannot_manage_foreign_appointment_idor(): void
    {
        $tech = $this->specialistUser();
        $specialist = $tech->specialists()->first();
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($svc, $specialist, $tech);

        $otherSvc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($otherSvc, $this->specialist(), $this->creator());
        $foreign = $this->scheduleOn($otherSvc, 1);

        $this->assertFalse(app(AgendaService::class)->canSee($tech, $foreign));

        $this->actingAs($tech)
            ->patch(route('appointments.cancel', $foreign), ['reason' => 'IDOR'])
            ->assertForbidden();
    }

    public function test_reschedule_is_authorized_at_policy_level(): void
    {
        $tech = $this->specialistUser();
        $otherSvc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $this->assignSpecialist($otherSvc, $this->specialist(), $this->creator());
        $foreign = $this->scheduleOn($otherSvc, 1);

        $this->actingAs($tech)
            ->patch(route('appointments.reschedule', $foreign), [
                'starts_at' => '2026-09-16T10:00',
                'ends_at' => '2026-09-16T11:00',
            ])
            ->assertForbidden();
    }

    public function test_self_grant_is_rejected(): void
    {
        $admin = $this->userWith(['appointments.manage'], 'admin');
        $tech = $this->specialistUser();

        $this->expectException(\LogicException::class);
        app(AgendaService::class)->grantAgenda($tech, $tech, $admin);
    }

    public function test_duplicate_grant_is_idempotent(): void
    {
        $admin = $this->userWith(['appointments.manage'], 'admin');
        $tech = $this->specialistUser();
        $grantee = $this->userWith(['appointments.view'], 'grantee');

        app(AgendaService::class)->grantAgenda($tech, $grantee, $admin);
        app(AgendaService::class)->grantAgenda($tech, $grantee, $admin);

        $this->assertSame(1, AgendaVisibilityGrant::where('grantor_user_id', $tech->id)->count());
    }

    public function test_grant_and_revoke_are_audited(): void
    {
        $admin = $this->userWith(['appointments.manage'], 'admin');
        $tech = $this->specialistUser();
        $grantee = $this->userWith(['appointments.view'], 'grantee');

        $grant = app(AgendaService::class)->grantAgenda($tech, $grantee, $admin);
        app(AgendaService::class)->revokeGrant($grant, $admin);

        $this->assertSame(1, AuditLog::where('action', 'agenda.granted')->count());
        $this->assertSame(1, AuditLog::where('action', 'agenda.revoked')->count());
    }

    public function test_grants_admin_only(): void
    {
        $admin = $this->userWith(['appointments.manage'], 'admin');
        $viewer = $this->userWith(['appointments.view'], 'viewer');

        $this->actingAs($admin)->get(route('appointments.grants'))->assertOk()->assertSee('Nueva delegación');
        $this->actingAs($viewer)->get(route('appointments.grants'))->assertForbidden();
    }

    public function test_grant_store_and_destroy_via_http(): void
    {
        $admin = $this->userWith(['appointments.manage', 'appointments.view'], 'admin');
        $tech = $this->specialistUser();
        $grantee = $this->userWith(['appointments.view'], 'grantee');

        $this->actingAs($admin)
            ->post(route('appointments.grants.store'), [
                'grantor_user_id' => $tech->id,
                'grantee_user_id' => $grantee->id,
            ])
            ->assertRedirect(route('appointments.grants'));

        $grant = AgendaVisibilityGrant::where('grantor_user_id', $tech->id)->firstOrFail();

        $this->actingAs($admin)
            ->delete(route('appointments.grants.destroy', $grant))
            ->assertRedirect(route('appointments.grants'));

        $this->assertNull(AgendaVisibilityGrant::find($grant->id));
    }
}
