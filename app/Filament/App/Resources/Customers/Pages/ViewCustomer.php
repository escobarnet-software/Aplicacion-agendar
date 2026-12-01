<?php

namespace App\Filament\App\Resources\Customers\Pages;

use App\Filament\App\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CustomerResource::blockAction(),
            CustomerResource::unblockAction(),
            EditAction::make()->slideOver()
                ->using(function (Customer $record, array $data, EditAction $action) {
                    $consent = (bool) ($action->getSchema()?->getRawState()['whatsapp_consent'] ?? false);
                    $record->fill($data);
                    CustomerResource::applyConsent($record, $consent);
                    $record->save();

                    return $record;
                }),
        ];
    }
}
