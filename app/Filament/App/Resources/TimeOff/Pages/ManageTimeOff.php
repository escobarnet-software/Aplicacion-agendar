<?php

namespace App\Filament\App\Resources\TimeOff\Pages;

use App\Filament\App\Actions\ExportExcelAction;
use App\Filament\App\Resources\TimeOff\TimeOffResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTimeOff extends ManageRecords
{
    protected static string $resource = TimeOffResource::class;

    protected static ?string $title = 'Feriados y ausencias';

    protected function getHeaderActions(): array
    {
        return [
            ExportExcelAction::make('export', 'feriados-y-ausencias', fn ($e, $d) => $e->timeOff($d['from'] ?? null, $d['to'] ?? null)),
            CreateAction::make()->label('Agregar cierre o ausencia'),
        ];
    }
}
