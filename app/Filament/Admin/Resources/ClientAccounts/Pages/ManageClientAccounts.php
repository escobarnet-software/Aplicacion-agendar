<?php

namespace App\Filament\Admin\Resources\ClientAccounts\Pages;

use App\Filament\Admin\Resources\ClientAccounts\ClientAccountResource;
use Filament\Resources\Pages\ManageRecords;

class ManageClientAccounts extends ManageRecords
{
    protected static string $resource = ClientAccountResource::class;

    protected static ?string $title = 'Clientes de la app';
}
