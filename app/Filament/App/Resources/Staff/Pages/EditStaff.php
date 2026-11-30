<?php

namespace App\Filament\App\Resources\Staff\Pages;

use App\Filament\App\Resources\Staff\StaffResource;
use App\Models\Staff;
use App\Services\ScheduleService;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditStaff extends EditRecord
{
    protected static string $resource = StaffResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make()
                ->hidden(fn () => $this->record->appointments()->exists()),
        ];
    }

    protected function afterSave(): void
    {
        if ($this->record->usesBusinessHours()) {
            app(ScheduleService::class)->setMode($this->record, Staff::MODE_FIXED);
        }
    }
}
