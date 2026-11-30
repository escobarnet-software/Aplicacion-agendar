<?php

namespace App\Filament\Admin\Resources\MessagePacks\Pages;

use App\Filament\Admin\Resources\MessagePacks\MessagePackResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageMessagePacks extends ManageRecords
{
    protected static string $resource = MessagePackResource::class;

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nuevo paquete')];
    }
}
