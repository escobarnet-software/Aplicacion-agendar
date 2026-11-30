<?php

namespace App\Filament\Admin\Resources\Businesses\RelationManagers;

use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class ServicesRelationManager extends RelationManager
{
    protected static string $relationship = 'services';

    protected static ?string $title = 'Servicios';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('duration_minutes')->label('Duración (min)')->numeric()->required(),
            TextInput::make('buffer_minutes')->label('Preparación (min)')->numeric(),
            TextInput::make('price')->label('Precio')->prefix('$')->numeric()->required(),
            Toggle::make('is_active')->label('Activo'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')->label('Servicio')->weight('medium'),
                TextColumn::make('duration_minutes')->label('Duración')->suffix(' min'),
                TextColumn::make('price')->label('Precio')->money('USD'),
                TextColumn::make('appointments_count')->label('Citas')->counts('appointments'),
                ToggleColumn::make('is_active')->label('Activo'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
