<?php

namespace App\Notifications;

use App\Enums\ServiceStatus;
use App\Models\Service;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificación de cierre/cancelación de servicio al especialista asignado (#36, D030).
 */
class ServiceClosedNotification extends Notification
{
    use Queueable;

    public function __construct(public readonly Service $service) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        $channels = ['database'];

        if ((bool) Setting::get('notifications.email_enabled', false)) {
            $channels[] = 'mail';
        }

        return $channels;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        $closed = $this->service->status === ServiceStatus::Finished
            ? 'finalizado'
            : 'cancelado';

        return [
            'title' => "Servicio {$closed}: {$this->service->number}",
            'text' => 'El servicio '.$this->service->number.' fue '.$closed
                .' ('.($this->service->client?->displayName() ?? 'sin cliente').').',
            'url' => route('services.show', $this->service),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $closed = $this->service->status === ServiceStatus::Finished
            ? 'finalizado'
            : 'cancelado';

        return (new MailMessage)
            ->subject("Servicio {$closed}: {$this->service->number}")
            ->line('El servicio '.$this->service->number.' fue '.$closed.'.')
            ->action('Ver servicio', route('services.show', $this->service));
    }
}
