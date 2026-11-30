<?php

namespace App\Filament\App\Resources\Staff\Pages;

use App\Filament\App\Resources\Staff\StaffResource;
use App\Models\Staff;
use App\Services\PlanLimitService;
use App\Services\ScheduleService;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateStaff extends CreateRecord
{
    protected static string $resource = StaffResource::class;

    protected function beforeCreate(): void
    {
        if (! app(PlanLimitService::class)->canAddStaff(Filament::getTenant())) {
            Notification::make()
                ->danger()
                ->title('Llegó al límite de profesionales de su plan')
                ->body('Puede agregar un profesional extra por $'.number_format(app(PlanLimitService::class)->extraStaffPrice(Filament::getTenant()), 2).' al mes desde «Mi plan», o subir de plan.')
                ->persistent()
                ->send();

            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }

    protected function afterCreate(): void
    {
        if ($this->record->usesBusinessHours()) {
            app(ScheduleService::class)->setMode($this->record, Staff::MODE_FIXED);
        }
    }
}
