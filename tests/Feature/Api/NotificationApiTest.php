<?php

namespace Tests\Feature\Api;

use App\Models\Client;
use App\Models\Service;
use App\Notifications\ServiceAssignedNotification;

/**
 * Notificaciones propias vía API (Fase 8, #36): solo se listan/marcan las del usuario
 * autenticado; marcar una de otro usuario → 404 (IDOR), nunca autorizado.
 */
class NotificationApiTest extends ApiTestCase
{
    private Service $service;

    protected function setUp(): void
    {
        parent::setUp();
        $client = Client::factory()->create();
        $this->service = Service::create([
            'number' => 'OS-9900001',
            'client_id' => $client->id,
            'service_type' => 'corrective',
            'priority' => 'normal',
            'status' => 'assigned',
            'problem_description' => 'Demo notificaciones API.',
            'requested_at' => now(),
            'created_by' => null,
        ]);
    }

    public function test_index_returns_only_own_notifications(): void
    {
        $target = $this->userWith([]);
        $other = $this->userWith([]);

        $target->notify(new ServiceAssignedNotification($this->service));
        $target->notify(new ServiceAssignedNotification($this->service));
        $other->notify(new ServiceAssignedNotification($this->service));

        $this->actingAsApiUser($target)
            ->getJson('/api/v1/notifications')
            ->assertOk()
            ->assertJsonPath('meta.total', 2);
    }

    public function test_mark_read_own_notification(): void
    {
        $target = $this->userWith([]);
        $target->notify(new ServiceAssignedNotification($this->service));

        $notification = $target->notifications()->first();

        $this->actingAsApiUser($target)
            ->postJson('/api/v1/notifications/'.$notification->id.'/read')
            ->assertOk()
            ->assertJsonStructure(['read_at']);

        $this->assertNotNull($notification->fresh()->read_at);
    }

    public function test_mark_read_others_notification_returns_404(): void
    {
        $target = $this->userWith([]);
        $other = $this->userWith([]);
        $target->notify(new ServiceAssignedNotification($this->service));

        $notification = $target->notifications()->first();

        $this->actingAsApiUser($other)
            ->postJson('/api/v1/notifications/'.$notification->id.'/read')
            ->assertNotFound();
    }

    public function test_mark_all_read(): void
    {
        $target = $this->userWith([]);
        $target->notify(new ServiceAssignedNotification($this->service));
        $target->notify(new ServiceAssignedNotification($this->service));

        $this->actingAsApiUser($target)
            ->postJson('/api/v1/notifications/read-all')
            ->assertOk()
            ->assertJson(['marked' => true]);

        $this->assertSame(0, $target->fresh()->unreadNotifications()->count());
    }
}
