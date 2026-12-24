<?php

namespace Tests\Feature\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AgendaService;
use App\Services\ServiceService;
use Carbon\Carbon;

class AgendaConflictTest extends ServiceTestCase
{
    private function agendaUser(): User
    {
        return $this->userWith(['services.assign', 'appointments.create', 'appointments.update']);
    }

    public function test_schedule_creates_active_appointment(): void
    {
        $user = $this->agendaUser();
        $svc = $this->service();
        $starts = Carbon::parse('2026-09-15 10:00:00');

        $appt = app(AgendaService::class)->schedule($svc->id, $starts, null, $user);

        $this->assertEquals(AppointmentStatus::Scheduled->value, $appt->status->value);
        $this->assertTrue($appt->isActive());
        $this->assertNotNull($appt->created_by);
    }

    public function test_overlap_for_same_service_is_rejected(): void
    {
        $user = $this->agendaUser();
        $svc = $this->service();
        $starts = Carbon::parse('2026-09-15 10:00:00');

        app(AgendaService::class)->schedule($svc->id, $starts, $starts->copy()->addHour(), $user);

        $this->expectException(\LogicException::class);
        app(AgendaService::class)->schedule($svc->id, $starts->copy()->addMinutes(30), $starts->copy()->addHour()->addMinutes(30), $user);
    }

    public function test_non_overlapping_turns_for_same_service_are_allowed(): void
    {
        $user = $this->agendaUser();
        $svc = $this->service();
        $starts = Carbon::parse('2026-09-15 10:00:00');

        app(AgendaService::class)->schedule($svc->id, $starts, $starts->copy()->addHour(), $user);
        $appt = app(AgendaService::class)->schedule($svc->id, $starts->copy()->addDay(), $starts->copy()->addDay()->addHour(), $user);

        $this->assertInstanceOf(Appointment::class, $appt);
    }

    public function test_conflict_considers_specialist_current_assignments_across_services(): void
    {
        $user = $this->agendaUser();
        $specialist = $this->specialist();

        $svcA = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $svcB = $this->service(['status' => ServiceStatus::Scheduled->value]);
        app(ServiceService::class)->assign($svcA, $specialist, $user);
        app(ServiceService::class)->assign($svcB, $specialist, $user);

        $starts = Carbon::parse('2026-09-15 10:00:00');
        app(AgendaService::class)->schedule($svcA->id, $starts, $starts->copy()->addHour(), $user);

        // El mismo especialista está asignado a svcB; el horario se solapa.
        $this->expectException(\LogicException::class);
        app(AgendaService::class)->schedule($svcB->id, $starts->copy()->addMinutes(30), $starts->copy()->addHour()->addMinutes(30), $user);
    }

    public function test_reschedule_marks_old_and_links_new(): void
    {
        $user = $this->agendaUser();
        $svc = $this->service();
        $original = Carbon::parse('2026-09-15 10:00:00');
        $appt = app(AgendaService::class)->schedule($svc->id, $original, $original->copy()->addHour(), $user);

        $newStarts = $original->copy()->addDay();
        $new = app(AgendaService::class)->reschedule($appt, $newStarts, $newStarts->copy()->addHour(), $user);

        $this->assertEquals(AppointmentStatus::Rescheduled->value, $appt->fresh()->status->value);
        $this->assertEquals(AppointmentStatus::Scheduled->value, $new->status->value);
        $this->assertEquals($appt->id, $new->rescheduled_from_id);
        $this->assertSame($svc->id, $new->service_id);
    }

    public function test_cancel_marks_appointment_cancelled(): void
    {
        $user = $this->agendaUser();
        $svc = $this->service();
        $starts = Carbon::parse('2026-09-15 10:00:00');
        $appt = app(AgendaService::class)->schedule($svc->id, $starts, $starts->copy()->addHour(), $user);

        app(AgendaService::class)->cancel($appt, 'Cliente canceló', $user);

        $this->assertEquals(AppointmentStatus::Cancelled->value, $appt->fresh()->status->value);
        $this->assertFalse($appt->fresh()->isActive());
    }

    public function test_only_active_turn_can_be_rescheduled(): void
    {
        $user = $this->agendaUser();
        $svc = $this->service();
        $starts = Carbon::parse('2026-09-15 10:00:00');
        $appt = app(AgendaService::class)->schedule($svc->id, $starts, $starts->copy()->addHour(), $user);
        app(AgendaService::class)->cancel($appt, 'x', $user);

        $this->expectException(\LogicException::class);
        app(AgendaService::class)->reschedule($appt->fresh(), $starts->copy()->addDay(), null, $user);
    }

    public function test_done_marks_appointment_done(): void
    {
        $user = $this->agendaUser();
        $svc = $this->service();
        $starts = Carbon::parse('2026-09-15 10:00:00');
        $appt = app(AgendaService::class)->schedule($svc->id, $starts, $starts->copy()->addHour(), $user);

        app(AgendaService::class)->done($appt, $user);

        $this->assertEquals(AppointmentStatus::Done->value, $appt->fresh()->status->value);
        $this->assertFalse($appt->fresh()->isActive());
    }
}
