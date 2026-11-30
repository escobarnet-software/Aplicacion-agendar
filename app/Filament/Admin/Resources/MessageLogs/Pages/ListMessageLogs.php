<?php

namespace App\Filament\Admin\Resources\MessageLogs\Pages;

use App\Filament\Admin\Actions\AdminExportAction;
use App\Filament\Admin\Resources\MessageLogs\MessageLogResource;
use Filament\Resources\Pages\ListRecords;

class ListMessageLogs extends ListRecords
{
    protected static string $resource = MessageLogResource::class;

    protected function getHeaderActions(): array
    {
        return [AdminExportAction::messages()];
    }
}
