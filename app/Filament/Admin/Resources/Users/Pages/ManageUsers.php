<?php

namespace App\Filament\Admin\Resources\Users\Pages;

use App\Filament\Admin\Resources\Users\UserResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    protected static ?string $title = 'Usuarios de negocios';

    protected function getHeaderActions(): array
    {
        return [CreateAction::make()->label('Nuevo usuario')->mutateDataUsing(fn (array $d) => $d + ['email_verified_at' => now()])];
    }
}
