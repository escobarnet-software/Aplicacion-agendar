<?php

namespace App\Filament\App\Resources\Staff\RelationManagers;

use App\Enums\TimeOffReason;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class TimeOffRelationManager extends RelationManager
{
    protected static string $relationship = 'timeOff';

    protected static ?string $title = 'Ausencias';

    protected static ?string $modelLabel = 'ausencia';

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            DateTimePicker::make('starts_at')->label('Desde')->seconds(false)->required()->native(false),
            DateTimePicker::make('ends_at')->label('Hasta')->seconds(false)->required()->native(false)->after('starts_at'),
            Select::make('reason')->label('Motivo')->options(TimeOffReason::class)->default(TimeOffReason::Vacation)->required()->native(false),
            TextInput::make('note')->label('Nota')->maxLength(255),
        ])->columns(2);
    }

    public function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('starts_at')->label('Desde')->dateTime('d/m/Y g:i A'),
                TextColumn::make('ends_at')->label('Hasta')->dateTime('d/m/Y g:i A'),
                TextColumn::make('reason')->label('Motivo')->badge(),
                TextColumn::make('note')->label('Nota')->placeholder('—'),
            ])
            ->headerActions([
                CreateAction::make()->label('Agregar ausencia')
                    ->mutateDataUsing(function (array $data) {
                        $data['business_id'] = Filament::getTenant()->getKey();

                        return $data;
                    }),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Sin ausencias registradas');
    }
}
