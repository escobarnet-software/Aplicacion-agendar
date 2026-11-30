<?php

namespace App\Filament\App\Resources\Customers\Pages;

use App\Filament\App\Actions\ExportExcelAction;
use App\Filament\App\Actions\ImportSpreadsheetAction;
use App\Filament\App\Resources\Customers\CustomerResource;
use App\Models\Customer;
use Filament\Actions\CreateAction;
use Filament\Facades\Filament;
use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportExcelAction::make('export', 'clientes', fn ($e, $d) => $e->customers($d['from'] ?? null, $d['to'] ?? null)),
            ImportSpreadsheetAction::make('customers')->visible(fn () => auth()->user()->can('create', Customer::class)),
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
