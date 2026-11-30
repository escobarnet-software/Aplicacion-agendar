<?php

namespace App\Filament\App\Resources\Staff\Pages;

use App\Filament\App\Actions\ExportExcelAction;
use App\Filament\App\Actions\ImportSpreadsheetAction;
use App\Filament\App\Resources\Staff\StaffResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListStaff extends ListRecords
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportExcelAction::make('export', 'profesionales', fn ($e) => $e->catalog('staff'), withDates: false),
            ImportSpreadsheetAction::make('staff'),
            CreateAction::make()->label('Nuevo profesional'),
        ];
    }
}
