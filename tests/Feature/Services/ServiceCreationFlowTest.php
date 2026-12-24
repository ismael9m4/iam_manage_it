<?php

namespace Tests\Feature\Services;

use App\Enums\AppointmentStatus;
use App\Enums\ServiceStatus;
use App\Models\Appointment;
use App\Models\Service;
use App\Models\ServiceAssignment;
use App\Models\User;

/**
 * Alta de servicio COMPLETA en una sola operación (#10):
 * - sin fecha => Pendiente (sin turno);
 * - con fecha => Programado y se crea su turno en la Agenda;
 * - con fecha + especialista => Asignado (turno + asignación vigente).
 * No se permite asignar sin programar ni asignar sin permiso (validado en backend).
 */
class ServiceCreationFlowTest extends ServiceTestCase
{
    private function creator(array $extraPermissions = []): User
    {
        return $this->userWith(array_merge(
            ['services.create', 'services.view'],
            $extraPermissions,
        ), 'operator');
    }

    private function appointmentFor(Service $service): ?Appointment
    {
        return Appointment::query()->where('service_id', $service->id)->latest('id')->first();
    }

    public function test_create_without_date_is_pending_without_turno(): void
    {
        $user = $this->creator();
        $client = $this->client();

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'problem_description' => 'Sin programar',
        ]);

        $this->assertEquals(ServiceStatus::Pending->value, $service->status->value);
        $this->assertNull($service->scheduled_date);
        $this->assertNull($this->appointmentFor($service));
    }

    public function test_create_with_date_programs_service_and_creates_turno(): void
    {
        $user = $this->creator();
        $client = $this->client();

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'scheduled_date' => '2026-09-18',
            'scheduled_time' => '15:30',
        ]);

        $this->assertEquals(ServiceStatus::Scheduled->value, $service->status->value);
        $this->assertSame('2026-09-18', $service->scheduled_date->format('Y-m-d'));

        $appointment = $this->appointmentFor($service);
        $this->assertNotNull($appointment, 'Programar el servicio debe crear su turno en la Agenda.');
        $this->assertEquals(AppointmentStatus::Scheduled, $appointment->status);
        $this->assertSame('2026-09-18 15:30', $appointment->starts_at->format('Y-m-d H:i'));
    }

    public function test_create_with_date_defaults_turno_time_to_0900(): void
    {
        $user = $this->creator();
        $client = $this->client();

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'scheduled_date' => '2026-09-18',
        ]);

        $this->assertSame('2026-09-18 09:00', $this->appointmentFor($service)->starts_at->format('Y-m-d H:i'));
    }

    public function test_create_with_date_and_specialist_creates_assigned_service(): void
    {
        $user = $this->creator(['services.assign']);
        $client = $this->client();
        $specialist = $this->specialist();

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'scheduled_date' => '2026-09-18',
            'scheduled_time' => '11:00',
            'specialist_id' => $specialist->id,
        ]);

        $this->assertEquals(ServiceStatus::Assigned->value, $service->status->value);
        $this->assertSame($specialist->id, $service->currentAssignment?->specialist_id);

        $this->assertNotNull($this->appointmentFor($service));
        $this->assertSame(
            1,
            ServiceAssignment::query()->where('service_id', $service->id)->whereNull('unassigned_at')->count(),
        );
    }

    public function test_create_with_specialist_but_no_date_is_rejected(): void
    {
        $user = $this->creator(['services.assign']);
        $client = $this->client();
        $specialist = $this->specialist();

        $this->actingAs($user)
            ->post(route('services.store'), [
                'client_id' => $client->id,
                'specialist_id' => $specialist->id,
            ])
            ->assertSessionHasErrors('specialist_id');

        $this->assertDatabaseCount('services', 0);
    }

    public function test_create_with_specialist_without_assign_permission_is_rejected(): void
    {
        $user = $this->creator();
        $client = $this->client();
        $specialist = $this->specialist();

        $this->actingAs($user)
            ->post(route('services.store'), [
                'client_id' => $client->id,
                'scheduled_date' => '2026-09-18',
                'specialist_id' => $specialist->id,
            ])
            ->assertSessionHasErrors('specialist_id');

        $this->assertDatabaseCount('services', 0);
    }

    public function test_create_persists_observations(): void
    {
        $user = $this->creator();
        $client = $this->client();

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'observations' => 'Dejar aviso al portero.',
        ]);

        $this->assertSame('Dejar aviso al portero.', $service->observations);
    }

    public function test_store_redirects_to_service_detail(): void
    {
        $user = $this->creator();
        $client = $this->client();

        $this->actingAs($user)
            ->post(route('services.store'), ['client_id' => $client->id])
            ->assertRedirect(route('services.show', Service::latest('id')->firstOrFail()));
    }

    public function test_assigning_after_creation_does_not_duplicate_the_turno(): void
    {
        $user = $this->creator(['services.update', 'services.assign']);
        $client = $this->client();

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'scheduled_date' => '2026-09-18',
        ]);

        $this->actingAs($user)
            ->post(route('services.assign', $service), ['specialist_id' => $this->specialist()->id])
            ->assertRedirect(route('services.show', $service));

        $this->assertSame(
            1,
            Appointment::query()->where('service_id', $service->id)
                ->where('status', AppointmentStatus::Scheduled->value)
                ->count(),
            'La asignación no debe crear un turno adicional.',
        );
    }

    public function test_schedule_route_accepts_the_patch_form(): void
    {
        $user = $this->creator(['services.update']);
        $service = $this->service(); // Pendiente

        // El formulario del detalle envía POST + _method=PATCH (antes enviaba POST
        // y la ruta PATCH respondía 405 MethodNotAllowedHttpException).
        $this->actingAs($user)
            ->post(route('services.schedule', $service), [
                '_method' => 'PATCH',
                'scheduled_date' => '2026-10-01',
                'scheduled_time' => '08:30',
            ])
            ->assertRedirect(route('services.show', $service));

        $this->assertEquals(ServiceStatus::Scheduled->value, $service->fresh()->status->value);
        $this->assertNotNull($this->appointmentFor($service->fresh()));
    }

    public function test_service_detail_schedule_form_declares_patch_method(): void
    {
        $user = $this->creator(['services.update']);
        $service = $this->service(); // Pendiente

        $this->actingAs($user)
            ->get(route('services.show', $service))
            ->assertOk()
            ->assertSee('value="PATCH"', false);
    }

    public function test_created_scheduled_service_appears_in_technician_agenda(): void
    {
        $client = $this->client();

        // Técnico vinculado a su especialista (D019).
        $tech = $this->userWith(
            ['appointments.view', 'appointments.update', 'services.create', 'services.update', 'services.assign'],
            'technician',
        );
        $specialist = $this->specialist(['user_id' => $tech->id]);

        $service = $this->createServiceViaHttp($tech, [
            'client_id' => $client->id,
            'scheduled_date' => '2026-09-18',
            'scheduled_time' => '14:00',
            'specialist_id' => $specialist->id,
        ]);

        $this->actingAs($tech)
            ->get(route('appointments.index'))
            ->assertOk()
            ->assertSee($service->number);
    }

    public function test_created_scheduled_service_has_one_active_turno_only(): void
    {
        $user = $this->creator();
        $client = $this->client();

        $service = $this->createServiceViaHttp($user, [
            'client_id' => $client->id,
            'scheduled_date' => '2026-09-18',
        ]);

        $this->assertSame(
            1,
            Appointment::query()->where('service_id', $service->id)->count(),
            'El alta programada debe generar exactamente un turno.',
        );
    }
}
