<?php

namespace App\Filament\Admin\Resources\Businesses\Pages;

use App\Filament\Admin\Resources\Businesses\BusinessResource;
use App\Services\AuditLogger;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;

class EditBusiness extends EditRecord
{
    protected static string $resource = BusinessResource::class;

    protected function getHeaderActions(): array
    {
        return [ViewAction::make()];
    }

    protected function afterSave(): void
    {
        app(AuditLogger::class)->log('negocio.editado_por_admin', $this->record, array_keys($this->record->getChanges()), $this->record);
    }
}
