<?php

namespace App\Notifications;

use App\Filament\App\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

/** Aviso en la campanita del panel cuando un cliente reserva desde la página pública. */
class NewOnlineBooking extends Notification
{
    use Queueable;

    public function __construct(public Appointment $appointment) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $a = $this->appointment->loadMissing(['customer', 'service', 'staff', 'business']);
        $start = $a->localStart();
        $when = $start->translatedFormat('l j \d\e F').', '.$start->format('g:i').' '.($start->hour < 12 ? 'a. m.' : 'p. m.');

        return FilamentNotification::make()
            ->title('Nueva solicitud de cita: '.$a->customer->name)
            ->body("{$a->service->name} con {$a->staff->name} · {$when}. Confírmela o recházela.")
            ->icon('heroicon-o-calendar-days')
            ->warning()
            ->actions([
                Action::make('ver')->label('Revisar solicitud')->button()->markAsRead()
                    ->url(AppointmentResource::getUrl('view', ['record' => $a], tenant: $a->business, panel: 'app')),
            ])
            ->getDatabaseMessage();
    }
}
