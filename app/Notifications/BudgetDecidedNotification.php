<?php

namespace App\Notifications;

use App\Models\Setting;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Notificación de resolución de presupuesto al creador (#36, D030).
 * Decisiones cubiertas: aprobado / rechazado / convertido.
 */
class BudgetDecidedNotification extends Notification
{
    use Queueable;

    /**
     * @param  string  $decision  aprobado|rechazado|convertido
     */
    public function __construct(
        public readonly string $budgetNumber,
        public readonly string $decision,
        public readonly ?string $clientName,
        public readonly string $url,
    ) {}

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
            'title' => "Presupuesto {$this->budgetNumber}: {$this->decision}",
            'text' => 'El presupuesto '.$this->budgetNumber.' fue '.$this->decision
                .($this->clientName ? ' ('.$this->clientName.').' : '.'),
            'url' => $this->url,
        ];
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("Presupuesto {$this->budgetNumber}: {$this->decision}")
            ->line('El presupuesto '.$this->budgetNumber.' fue '.$this->decision.'.')
            ->action('Ver presupuesto', $this->url);
    }
}
