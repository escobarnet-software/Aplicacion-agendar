<?php

namespace App\Filament\App\Resources\Services\Pages;

use App\Filament\App\Actions\ExportExcelAction;
use App\Filament\App\Resources\Services\ServiceResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageServices extends ManageRecords
{
    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportExcelAction::make('export', 'servicios', fn ($e) => $e->catalog('services'), withDates: false),
            CreateAction::make()->label('Nuevo servicio')->slideOver(),
        ];
    }
}
