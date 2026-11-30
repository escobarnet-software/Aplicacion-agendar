<?php

namespace App\Filament\App\Resources\TimeOff;

use App\Enums\TimeOffReason;
use App\Filament\App\Resources\TimeOff\Pages\ManageTimeOff;
use App\Models\TimeOff;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/** Cierres del negocio (feriados) y ausencias de cualquier profesional. */
class TimeOffResource extends Resource
{
    protected static ?string $model = TimeOff::class;

    protected static ?string $tenantRelationshipName = 'timeOff';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static string|UnitEnum|null $navigationGroup = 'Mi negocio';

    protected static ?string $modelLabel = 'cierre o ausencia';

    protected static ?string $pluralModelLabel = 'cierres y ausencias';

    protected static ?string $navigationLabel = 'Feriados y ausencias';

    protected static ?string $slug = 'cierres';

    protected static ?int $navigationSort = 30;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('staff_id')
                ->label('¿A quién aplica?')
                ->relationship('staff', 'name')
                ->placeholder('Todo el negocio (cerrado)')
                ->native(false)
                ->columnSpanFull(),
            DateTimePicker::make('starts_at')->label('Desde')->seconds(false)->required()->native(false),
            DateTimePicker::make('ends_at')->label('Hasta')->seconds(false)->required()->native(false)->after('starts_at'),
            Select::make('reason')->label('Motivo')->options(TimeOffReason::class)->default(TimeOffReason::Holiday)->required()->native(false),
            TextInput::make('note')->label('Nota')->placeholder('Día del Trabajo')->maxLength(255),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at', 'desc')
            ->columns([
                TextColumn::make('staff.name')->label('Aplica a')->placeholder('Todo el negocio')->weight('medium'),
                TextColumn::make('starts_at')->label('Desde')->dateTime('D d/m/Y g:i A')->sortable(),
                TextColumn::make('ends_at')->label('Hasta')->dateTime('D d/m/Y g:i A'),
                TextColumn::make('reason')->label('Motivo')->badge(),
                TextColumn::make('note')->label('Nota')->placeholder('—'),
            ])
            ->filters([
                Filter::make('upcoming')->label('Próximos')->default()
                    ->query(fn (Builder $query) => $query->where('ends_at', '>=', now())),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateIcon(Heroicon::OutlinedCalendarDays)
            ->emptyStateHeading('Sin cierres programados')
            ->emptyStateDescription('Registre feriados o vacaciones y esos horarios dejarán de ofrecerse para reservar.');
    }

    public static function getPages(): array
    {
        return ['index' => ManageTimeOff::route('/')];
    }
}
