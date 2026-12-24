<?php

namespace Tests\Feature\Notifications;

use App\Enums\ServiceStatus;
use App\Models\Client;
use App\Models\Service;
use App\Models\Setting;
use App\Models\Specialist;
use App\Models\User;
use App\Notifications\ServiceAssignedNotification;
use App\Notifications\ServiceClosedNotification;
use App\Services\ServiceService;
use Tests\Feature\F8\F8TestCase;

/**
 * Notificaciones Fase 8 (#36, D030): se disparan al asignar/cerrar servicios y al
 * decidir presupuestos; canal database siempre, mail solo si notifications.email_enabled.
 * Centro web: solo notificaciones propias (IDOR → 404); marcar leídas.
 */
class NotificationTest extends F8TestCase
{
    private User $actor;

    private User $specialistUser;

    private Client $client;

    private Specialist $specialist;

    private ServiceService $services;

    protected function setUp(): void
    {
        parent::setUp();
        $this->enableModules(['services', 'notifications']);

        $this->services = app(ServiceService::class);
        $this->client = Client::factory()->create();
        $this->actor = $this->userWith(['services.view', 'services.update', 'services.close', 'specialists.view', 'notifications.view']);
        $this->specialistUser = $this->userWith(['notifications.view']);
        $this->specialist = Specialist::factory()->create([
            'user_id' => $this->specialistUser->id,
            'first_name' => 'Técnico',
            'last_name' => 'Demo',
        ]);
    }

    private function openAssignedService(): Service
    {
        $service = $this->services->create([
            'client_id' => $this->client->id,
            'service_type' => 'corrective',
            'priority' => 'normal',
            'problem_description' => 'Equipo con falla.',
            'requested_at' => now(),
        ], [], $this->actor);
        $this->services->schedule($service, ['scheduled_date' => now()->addDay()->toDateString()], $this->actor);

        return $this->services->assign($service, $this->specialist, $this->actor);
    }

    private function closeService(Service $service): Service
    {
        $this->services->changeStatus($service, ServiceStatus::InProgress, [], $this->actor);

        return $this->services->close($service, [
            'work_performed' => 'Reparación realizada.',
            'summary_for_history' => 'Diagnóstico y reparación completa.',
        ], $this->actor);
    }

    public function test_assignment_notifies_specialist_user(): void
    {
        $this->openAssignedService();

        $this->assertSame(1, $this->specialistUser->notifications()->count());
        $this->assertSame(1, $this->specialistUser->notifications()->where('type', ServiceAssignedNotification::class)->count());
        $this->assertSame(1, $this->specialistUser->unreadNotifications()->count());
    }

    public function test_close_notifies_assigned_specialist(): void
    {
        $service = $this->openAssignedService();
        $this->closeService($service);

        $this->assertSame(1, $this->specialistUser->notifications()->where('type', ServiceClosedNotification::class)->count());
    }

    public function test_database_channel_always_and_mail_conditional(): void
    {
        $service = $this->openAssignedService();

        $notification = new ServiceAssignedNotification($service);
        $this->assertSame(['database'], $notification->via($this->specialistUser));

        Setting::set('notifications.email_enabled', true, 'notifications');
        $this->assertSame(['database', 'mail'], $notification->via($this->specialistUser));
    }

    public function test_index_requires_notifications_permission(): void
    {
        $this->actingAs($this->actor)
            ->get('/notifications')
            ->assertOk();

        $noPerm = $this->userWith(['services.view']);
        $this->assertFalse($noPerm->hasPermissionTo('notifications.view'), 'noPerm debería carecer de notifications.view');
        $this->actingAs($noPerm)
            ->get('/notifications')
            ->assertForbidden();
    }

    public function test_mark_all_read(): void
    {
        $this->openAssignedService();
        $this->assertSame(1, $this->specialistUser->unreadNotifications()->count());

        $this->actingAs($this->specialistUser)
            ->post('/notifications/mark-all-read')
            ->assertRedirect();

        $this->assertSame(0, $this->specialistUser->fresh()->unreadNotifications()->count());
    }

    public function test_cannot_read_someone_elses_notification(): void
    {
        $this->openAssignedService();
        $notification = $this->specialistUser->notifications()->first();

        $other = $this->userWith(['notifications.view']);

        $this->actingAs($other)
            ->get('/notifications/'.$notification->id)
            ->assertNotFound();
    }

    public function test_show_marks_own_notification_as_read_and_redirects(): void
    {
        $service = $this->openAssignedService();
        $notification = $this->specialistUser->notifications()->first();

        $this->actingAs($this->specialistUser)
            ->get('/notifications/'.$notification->id)
            ->assertRedirect(route('services.show', $service));

        $this->assertNotNull($notification->fresh()->read_at);
    }
}
