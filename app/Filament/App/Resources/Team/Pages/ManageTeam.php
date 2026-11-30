<?php

namespace App\Filament\App\Resources\Team\Pages;

use App\Filament\App\Resources\Team\TeamResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageTeam extends ManageRecords
{
    protected static string $resource = TeamResource::class;

    protected static ?string $title = 'Equipo y accesos';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->label('Invitar usuario')
                ->mutateDataUsing(function (array $data): array {
                    // Las cuentas creadas por el dueño ya quedan verificadas.
                    $data['email_verified_at'] = now();

                    return $data;
                }),
        ];
    }
}
