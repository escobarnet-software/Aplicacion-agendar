<?php

namespace App\Filament\App\Resources\Services;

use App\Filament\App\Resources\Services\Pages\ManageServices;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static string|UnitEnum|null $navigationGroup = 'Mi negocio';

    protected static ?string $modelLabel = 'servicio';

    protected static ?string $pluralModelLabel = 'servicios';

    protected static ?string $slug = 'servicios';

    protected static ?int $navigationSort = 10;

    public static function durationOptions(): array
    {
        return collect([10, 15, 20, 30, 40, 45, 60, 75, 90, 120, 150, 180, 240])
            ->mapWithKeys(fn ($m) => [$m => $m < 60 ? "{$m} min" : (intdiv($m, 60).' h'.($m % 60 ? ' '.($m % 60).' min' : ''))])
            ->all();
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Grid::make(['default' => 1, 'md' => 2])->schema([
                TextInput::make('name')
                    ->label('Nombre')
                    ->placeholder('Limpieza dental')
                    ->required()
                    ->maxLength(120)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label('Descripción (opcional)')
                    ->helperText('Se muestra en su página de reservas.')
                    ->rows(2)
                    ->maxLength(255)
                    ->columnSpanFull(),
                Select::make('duration_minutes')
                    ->label('Duración')
                    ->options(static::durationOptions())
                    ->default(30)
                    ->required()
                    ->native(false),
                Select::make('buffer_minutes')
                    ->label('Tiempo de preparación después')
                    ->helperText('Limpieza o descanso entre clientes.')
                    ->options([0 => 'Sin tiempo extra', 5 => '5 min', 10 => '10 min', 15 => '15 min', 20 => '20 min', 30 => '30 min'])
                    ->default(0)
                    ->native(false),
                TextInput::make('price')
                    ->label('Precio')
                    ->prefix('$')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->default(0)
                    ->required(),
                TextInput::make('deposit_amount')
                    ->label('Anticipo (opcional)')
                    ->prefix('$')
                    ->numeric()
                    ->minValue(0)
                    ->step(0.01)
                    ->helperText('Solo informativo por ahora.'),
                CheckboxList::make('staff')
                    ->label('¿Quién lo atiende?')
                    ->relationship('staff', 'name')
                    ->columns(2)
                    ->bulkToggleable()
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Visible para reservar')
                    ->default(true),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->reorderable('sort_order')
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('name')->label('Servicio')->searchable()->weight('medium')
                    ->description(fn (Service $record) => $record->description),
                TextColumn::make('duration_minutes')->label('Duración')
                    ->formatStateUsing(fn (Service $record) => $record->formattedDuration()),
                TextColumn::make('price')->label('Precio')->money('USD')->alignEnd(),
                TextColumn::make('staff_count')->label('Profesionales')->counts('staff')->alignCenter(),
                ToggleColumn::make('is_active')->label('Activo'),
            ])
            ->recordActions([
                EditAction::make()->slideOver(),
                DeleteAction::make()
                    ->hidden(fn (Service $record) => $record->appointments()->exists())
                    ->tooltip('Para conservar el historial, desactívelo en lugar de borrarlo.'),
            ])
            ->emptyStateIcon(Heroicon::OutlinedSparkles)
            ->emptyStateHeading('Aún no tiene servicios')
            ->emptyStateDescription('Agregue lo que ofrece, con su duración y precio, para que sus clientes puedan reservar.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageServices::route('/'),
        ];
    }
}
