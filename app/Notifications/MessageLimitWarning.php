<?php

namespace App\Notifications;

use App\Models\Business;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MessageLimitWarning extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Business $business,
        public int $percent,
        public int $used,
        public int $limit,
    ) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $app = config('saas.name');

        return (new MailMessage)
            ->subject($this->percent >= 100
                ? "Llegó al límite de mensajes de WhatsApp de este mes — {$app}"
                : "Ya usó el {$this->percent}% de sus mensajes de WhatsApp — {$app}")
            ->greeting("Hola, {$notifiable->name}")
            ->line($this->percent >= 100
                ? "{$this->business->name} usó los {$this->limit} mensajes de su plan este mes. Las citas se siguen guardando, pero los recordatorios por WhatsApp están en pausa hasta el próximo mes."
                : "{$this->business->name} ha enviado {$this->used} de {$this->limit} mensajes incluidos en su plan este mes.")
            ->line('Si necesita más mensajes, puede cambiarse a un plan superior.')
            ->action('Ver mi plan', url('/app'));
    }

    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title($this->percent >= 100 ? 'Llegó al límite de mensajes del mes' : "Ya usó el {$this->percent}% de sus mensajes")
            ->body("{$this->used} de {$this->limit} mensajes de WhatsApp enviados este mes.")
            ->icon('heroicon-o-chat-bubble-left-ellipsis')
            ->{$this->percent >= 100 ? 'danger' : 'warning'}()
            ->getDatabaseMessage();
    }
}
