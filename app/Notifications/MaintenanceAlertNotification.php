<?php

namespace App\Notifications;

use App\Models\Alert;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MaintenanceAlertNotification extends Notification implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new notification instance.
     */
    public function __construct(
        public readonly Alert $alert,
    ) {}

    /**
     * Get the notification's delivery channels.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    /**
     * Get the mail representation of the notification.
     */
    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject("[Manutencore] {$this->alert->title}")
            ->line($this->alert->message)
            ->action('Abrir alertas', route('alerts.index'))
            ->line('Acesse o sistema para tratar a manutenção.');
    }

    /**
     * Get the array representation of the notification.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'alert_id' => $this->alert->id,
            'company_id' => $this->alert->company_id,
            'maintenance_order_id' => $this->alert->maintenance_order_id,
            'equipment_id' => $this->alert->equipment_id,
            'type' => $this->alert->type->value,
            'level' => $this->alert->level->value,
            'title' => $this->alert->title,
            'message' => $this->alert->message,
            'created_at' => $this->alert->created_at?->toISOString(),
        ];
    }
}
