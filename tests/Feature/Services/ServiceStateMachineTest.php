<?php

namespace Tests\Feature\Services;

use App\Enums\ServiceStatus;
use App\Models\ServiceEvent;
use App\Models\User;
use App\Services\ServiceService;

class ServiceStateMachineTest extends ServiceTestCase
{
    private function allowedUser(): User
    {
        return $this->userWith(['services.create', 'services.update', 'services.assign', 'services.close', 'services.cancel']);
    }

    public function test_pending_can_schedule_to_scheduled(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service();

        $this->actingAs($user)
            ->patch(route('services.schedule', $svc), [
                'scheduled_date' => now()->addDays(2)->toDateString(),
                'scheduled_time' => '10:00',
            ])
            ->assertRedirect(route('services.show', $svc));

        $svc->refresh();
        $this->assertEquals(ServiceStatus::Scheduled->value, $svc->status->value);
        $this->assertNotNull($svc->scheduled_date);
        $this->assertSame('10:00', $svc->scheduled_time?->format('H:i'));
    }

    public function test_pending_cannot_skip_schedule_directly_to_assigned(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service();
        $specialist = $this->specialist();

        $this->actingAs($user)
            ->post(route('services.assign', $svc), ['specialist_id' => $specialist->id])
            ->assertSessionHas('error');

        $this->assertEquals(ServiceStatus::Pending->value, $svc->fresh()->status->value);
        $this->assertNull($svc->fresh()->currentAssignment);
    }

    public function test_scheduled_can_be_assigned(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service(['status' => ServiceStatus::Scheduled->value]);
        $specialist = $this->specialist();

        $this->actingAs($user)
            ->post(route('services.assign', $svc), ['specialist_id' => $specialist->id])
            ->assertRedirect(route('services.show', $svc));

        $svc->refresh();
        $this->assertEquals(ServiceStatus::Assigned->value, $svc->status->value);
        $this->assertSame($specialist->id, $svc->currentAssignment->specialist_id);
    }

    public function test_assigned_can_go_to_in_progress(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service(['status' => ServiceStatus::Assigned->value]);

        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::InProgress->value])
            ->assertRedirect(route('services.show', $svc));

        $this->assertEquals(ServiceStatus::InProgress->value, $svc->fresh()->status->value);
    }

    public function test_in_progress_can_wait_for_parts_and_continue(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service(['status' => ServiceStatus::InProgress->value]);

        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::WaitingParts->value])
            ->assertRedirect(route('services.show', $svc));
        $this->assertEquals(ServiceStatus::WaitingParts->value, $svc->fresh()->status->value);

        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::InProgress->value])
            ->assertRedirect(route('services.show', $svc));
        $this->assertEquals(ServiceStatus::InProgress->value, $svc->fresh()->status->value);
    }

    public function test_in_progress_can_finish_requiring_summary(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service(['status' => ServiceStatus::InProgress->value]);

        // Sin resumen: se rechaza la transición (error de dominio, #96/#98).
        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::Finished->value])
            ->assertSessionHas('error');

        $this->assertEquals(ServiceStatus::InProgress->value, $svc->fresh()->status->value);

        $this->actingAs($user)
            ->patch(route('services.status', $svc), [
                'status' => ServiceStatus::Finished->value,
                'summary_for_history' => 'Placa reemplazada, equipo OK',
                'work_performed' => 'Reemplazo de placa',
                'final_condition' => 'Operativo',
                'time_spent_minutes' => 90,
            ])
            ->assertRedirect(route('services.show', $svc));

        $svc->refresh();
        $this->assertEquals(ServiceStatus::Finished->value, $svc->status->value);
        $this->assertNotNull($svc->finished_at);
        $this->assertEquals('Placa reemplazada, equipo OK', $svc->summary_for_history);
    }

    public function test_service_can_be_cancelled_from_pending_and_other_states(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service();

        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::Cancelled->value, 'observations' => 'Cliente desiste'])
            ->assertRedirect(route('services.show', $svc));

        $this->assertEquals(ServiceStatus::Cancelled->value, $svc->fresh()->status->value);
    }

    public function test_terminal_states_are_final(): void
    {
        $user = $this->allowedUser();

        $finished = $this->service([
            'status' => ServiceStatus::Finished->value,
            'summary_for_history' => 'ok',
        ]);
        $this->actingAs($user)
            ->patch(route('services.status', $finished), ['status' => ServiceStatus::InProgress->value])
            ->assertSessionHas('error');
        $this->assertEquals(ServiceStatus::Finished->value, $finished->fresh()->status->value);

        $cancelled = $this->service(['status' => ServiceStatus::Cancelled->value]);
        $this->actingAs($user)
            ->patch(route('services.status', $cancelled), ['status' => ServiceStatus::Assigned->value])
            ->assertSessionHas('error');
        $this->assertEquals(ServiceStatus::Cancelled->value, $cancelled->fresh()->status->value);
    }

    public function test_status_change_records_event(): void
    {
        $user = $this->allowedUser();
        $svc = $this->service(['status' => ServiceStatus::Assigned->value]);

        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::InProgress->value]);

        $event = ServiceEvent::where('service_id', $svc->id)->where('event_type', 'service.status_changed')->first();
        $this->assertNotNull($event);
        $this->assertEquals(ServiceStatus::Assigned->value, $event->from_value);
        $this->assertEquals(ServiceStatus::InProgress->value, $event->to_value);
    }

    public function test_close_requires_services_close_permission(): void
    {
        $user = $this->userWith(['services.view', 'services.update']);
        $svc = $this->service(['status' => ServiceStatus::InProgress->value]);

        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::Finished->value, 'summary_for_history' => 'ok'])
            ->assertForbidden();
    }

    public function test_cancel_requires_services_cancel_permission(): void
    {
        $user = $this->userWith(['services.view', 'services.update']);
        $svc = $this->service();

        $this->actingAs($user)
            ->patch(route('services.status', $svc), ['status' => ServiceStatus::Cancelled->value])
            ->assertForbidden();
    }

    public function test_service_layer_rejects_invalid_transition(): void
    {
        $this->expectException(\LogicException::class);

        $svc = $this->service(['status' => ServiceStatus::Pending->value]);
        app(ServiceService::class)->changeStatus($svc, ServiceStatus::InProgress, [], null);
    }
}
