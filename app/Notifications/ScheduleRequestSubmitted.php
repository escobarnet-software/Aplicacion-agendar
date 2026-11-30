<?php

namespace App\Notifications;

use App\Models\ScheduleRequest;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class ScheduleRequestSubmitted extends Notification
{
    public function __construct(public ScheduleRequest $request) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $staff = $this->request->staff()->withoutGlobalScopes()->first();

        return FilamentNotification::make()
            ->title($staff?->name.' propone un nuevo horario')
            ->body($this->request->summary())
            ->icon('heroicon-o-clock')
            ->info()
            ->getDatabaseMessage();
    }
}
