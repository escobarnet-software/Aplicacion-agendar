<?php

namespace App\Filament\Admin\Resources\Businesses\RelationManagers;

use App\Services\ScheduleService;
use Filament\Actions\EditAction;
use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ColorColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class StaffRelationManager extends RelationManager
{
    protected static string $relationship = 'staff';

    protected static ?string $title = 'Profesionales';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required(),
            TextInput::make('specialty')->label('Especialidad'),
            ColorPicker::make('color')->label('Color'),
            Select::make('schedule_mode')->label('Horario')->options(['fijo' => 'Del negocio', 'personalizado' => 'Personalizado'])->native(false),
            Toggle::make('is_active')->label('Activo'),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                ColorColumn::make('color')->label(''),
                TextColumn::make('name')->label('Nombre')->weight('medium')->description(fn ($r) => $r->specialty),
                TextColumn::make('hours')->label('Horario')->state(fn ($r) => ScheduleService::describe($r->workingHours()->get()->toArray()))->wrap(),
                TextColumn::make('appointments_count')->label('Citas')->counts('appointments'),
                ToggleColumn::make('is_active')->label('Activo'),
            ])
            ->recordActions([EditAction::make()]);
    }
}
