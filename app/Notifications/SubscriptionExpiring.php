<?php

namespace App\Notifications;

use App\Enums\SubscriptionState;
use App\Models\Business;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class SubscriptionExpiring extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Business $business, public SubscriptionState $state, public int $days) {}

    public function via(object $notifiable): array
    {
        return ['mail', 'database'];
    }

    protected function title(): string
    {
        $d = $this->days === 1 ? '1 día' : "{$this->days} días";

        return match ($this->state) {
            SubscriptionState::Trial => "Su prueba gratis termina en {$d}",
            SubscriptionState::Grace => "Su suscripción venció: le quedan {$d} de gracia",
            default => "Su plan vence en {$d}",
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        return (new MailMessage)
            ->subject($this->title().' — '.config('saas.name'))
            ->greeting("Hola, {$notifiable->name}")
            ->line($this->title().'.')
            ->line('Renueve para que sus clientes sigan reservando y recibiendo recordatorios. Nunca borramos su información.')
            ->line(config('saas.payment_instructions'))
            ->action('Ver mi plan', url('/app/'.$this->business->slug.'/mi-plan'));
    }

    public function toDatabase(object $notifiable): array
    {
        return FilamentNotification::make()
            ->title($this->title())
            ->body('Renueve desde «Mi plan» para no interrumpir sus reservas.')
            ->icon('heroicon-o-credit-card')
            ->warning()
            ->getDatabaseMessage();
    }
}
