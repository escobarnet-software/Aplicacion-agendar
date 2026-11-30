<?php

namespace App\Filament\Admin\Resources\Businesses\Pages;

use App\Filament\Admin\Resources\Businesses\BusinessResource;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use STS\FilamentImpersonate\Actions\Impersonate;

class ViewBusiness extends ViewRecord
{
    protected static string $resource = BusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            BusinessResource::paymentAction(),
            BusinessResource::sellPackAction(),
            BusinessResource::extraStaffAction(),
            Impersonate::make()->label('Entrar como el negocio')
                ->record($this->record->owner)
                ->redirectTo(url('/app/'.$this->record->slug)),
            BusinessResource::suspendAction(),
            BusinessResource::reactivateAction(),
        ];
    }
}
