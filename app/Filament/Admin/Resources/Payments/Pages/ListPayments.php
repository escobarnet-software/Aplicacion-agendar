<?php

namespace App\Filament\Admin\Resources\Payments\Pages;

use App\Filament\Admin\Actions\AdminExportAction;
use App\Filament\Admin\Resources\Payments\PaymentResource;
use Filament\Resources\Pages\ListRecords;

class ListPayments extends ListRecords
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [AdminExportAction::payments()];
    }
}
