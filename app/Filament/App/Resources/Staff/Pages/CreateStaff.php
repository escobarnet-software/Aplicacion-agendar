<?php

namespace App\Filament\App\Resources\Staff\Pages;

use App\Filament\App\Resources\Staff\StaffResource;
use App\Services\PlanLimitService;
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
                ->body('Cámbiese a un plan superior para agregar más profesionales.')
                ->persistent()
                ->send();

            $this->halt();
        }
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
