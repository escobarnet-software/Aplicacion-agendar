<?php

namespace App\Filament\App\Resources\Customers\Pages;

use App\Filament\App\Resources\Customers\CustomerResource;
use App\Filament\Imports\CustomerImporter;
use App\Models\Customer;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ImportAction::make()
                ->label('Importar CSV')
                ->color('gray')
                ->importer(CustomerImporter::class)
                ->options(['business_id' => Filament::getTenant()->getKey()])
                ->visible(fn () => auth()->user()->can('create', Customer::class)),
            CreateAction::make()
                ->label('Nuevo cliente')
                ->slideOver()
                ->using(function (array $data, CreateAction $action) {
                    $consent = (bool) ($action->getSchema()?->getRawState()['whatsapp_consent'] ?? true);
                    $customer = new Customer($data);
                    $customer->business_id = Filament::getTenant()->getKey();
                    CustomerResource::applyConsent($customer, $consent);
                    $customer->save();

                    return $customer;
                }),
        ];
    }
}
