<?php

namespace App\Filament\Admin\Resources\AllCustomers\Pages;

use App\Filament\Admin\Resources\AllCustomers\AllCustomerResource;
use Filament\Resources\Pages\ManageRecords;

class ManageAllCustomers extends ManageRecords
{
    protected static string $resource = AllCustomerResource::class;
}
