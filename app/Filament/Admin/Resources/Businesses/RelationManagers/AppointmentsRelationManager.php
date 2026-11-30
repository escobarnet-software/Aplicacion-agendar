<?php

namespace App\Filament\Admin\Resources\Businesses\RelationManagers;

use App\Enums\AppointmentStatus;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class AppointmentsRelationManager extends RelationManager
{
    protected static string $relationship = 'appointments';

    protected static ?string $title = 'Citas';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('status')->label('Estado')->options(AppointmentStatus::class)->required()->native(false),
            Textarea::make('notes')->label('Notas')->rows(2),
        ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['customer', 'service', 'staff']))
            ->columns([
                TextColumn::make('starts_at')->label('Fecha')->dateTime('d/m/Y g:i A')->sortable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable(),
                TextColumn::make('service.name')->label('Servicio'),
                TextColumn::make('staff.name')->label('Profesional'),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('source')->label('Origen')->badge()->color('gray'),
                TextColumn::make('price')->label('Precio')->money('USD'),
            ])
            ->filters([SelectFilter::make('status')->label('Estado')->options(AppointmentStatus::class)])
            ->recordActions([EditAction::make()]);
    }
}
