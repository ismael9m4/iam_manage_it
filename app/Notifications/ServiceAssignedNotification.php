<?php

namespace App\Notifications;

use App\Models\Service;
use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificación de asignación/reasignación de servicio (#36, D030).
 * Canal database siempre; mail solo si notifications.email_enabled está activo.
 */
class ServiceAssignedNotification extends Notification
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
        return [
            'title' => 'Servicio asignado: '.$this->service->number,
            'text' => 'Se le asignó el servicio '.$this->service->number
                .' ('.($this->service->client?->displayName() ?? 'sin cliente').').',
            'url' => route('services.show', $this->service),
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject('Servicio asignado: '.$this->service->number)
            ->line('Se le asignó el servicio '.$this->service->number.'.')
            ->line('Cliente: '.($this->service->client?->displayName() ?? 'Sin cliente').'.')
            ->action('Ver servicio', route('services.show', $this->service));
    }
}
