<?php

namespace App\Notifications;

use App\Models\ScheduleRequest;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class ScheduleRequestReviewed extends Notification
{
    public function __construct(public ScheduleRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $approved = $this->request->status === ScheduleRequest::APPROVED;

        return FilamentNotification::make()
            ->title($approved ? 'Su horario fue aprobado' : 'Su propuesta de horario no fue aprobada')
            ->body($approved ? $this->request->summary() : ($this->request->response ?: 'Hable con el dueño del negocio.'))
            ->icon('heroicon-o-clock')
            ->{$approved ? 'success' : 'warning'}()
            ->getDatabaseMessage();
    }
}
