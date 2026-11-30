<?php

namespace App\Filament\App\Resources\Customers\RelationManagers;

use Filament\Resources\RelationManagers\RelationManager;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    protected static ?string $title = 'Historial de citas';

    public function isReadOnly(): bool
    {
        return true;
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('starts_at')->label('Fecha')->dateTime('D d/m/Y · g:i A')->sortable(),
                TextColumn::make('service.name')->label('Servicio'),
                TextColumn::make('staff.name')->label('Profesional'),
                TextColumn::make('price')->label('Precio')->money('USD'),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->emptyStateHeading('Este cliente aún no tiene citas');
    }
}
