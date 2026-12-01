<?php

namespace App\Filament\Admin\Resources\Plans;

use App\Enums\BookingMode;
use App\Filament\Admin\Resources\Plans\Pages\ManagePlans;
use App\Models\Plan;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Planes y precios. Lo que se cambie aquí se refleja al instante en la landing,
 * en «Mi plan» de cada negocio y en los límites de profesionales y mensajes.
 */
class PlanResource extends Resource
{
    protected static ?string $model = Plan::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static string|UnitEnum|null $navigationGroup = 'Facturación';

    protected static ?string $modelLabel = 'plan';

    protected static ?string $pluralModelLabel = 'planes';

    protected static ?string $slug = 'planes';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(60),
            TextInput::make('slug')->label('Identificador')->required()->alphaDash()->unique(ignoreRecord: true),
            TextInput::make('description')->label('Para quién es')->maxLength(160)->columnSpanFull(),
            TextInput::make('monthly_price')->label('Precio mensual')->prefix('$')->numeric()->minValue(0)->required(),
            TextInput::make('max_staff')->label('Profesionales, mesas, espacios o habitaciones incluidos')->numeric()->minValue(1)->required(),
            TextInput::make('extra_staff_price')->label('Precio por profesional extra (mensual)')->prefix('$')->numeric()->minValue(0)->default(5)->required(),
            TextInput::make('max_messages_per_month')->label('Mensajes de WhatsApp al mes')->numeric()->minValue(0)->required(),
            TextInput::make('sort_order')->label('Orden')->numeric()->default(0),
            TagsInput::make('features')->label('Lo que incluye (una línea por elemento)')->columnSpanFull()->reorderable(),
            CheckboxList::make('modes')->label('¿Para qué rubros es este plan?')
                ->helperText('Si no marca ninguno, sirve para todos.')
                ->options(BookingMode::class)->columns(['default' => 1, 'md' => 3])->columnSpanFull(),
            Toggle::make('allows_deposits')->label('Incluye cobro de anticipo')
                ->helperText('El negocio pide anticipo con su propio enlace de pago o cuenta.'),
            Toggle::make('allows_orders')->label('Incluye pedidos para llevar (restaurantes)'),
            Toggle::make('is_featured')->label('Destacado («El más elegido»)'),
            Toggle::make('is_active')->label('Visible y a la venta')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Plan')->weight('medium')->description(fn (Plan $r) => $r->description),
                TextColumn::make('monthly_price')->label('Precio')->money('USD'),
                TextColumn::make('max_staff')->label('Profesionales')->alignCenter(),
                TextColumn::make('extra_staff_price')->label('Extra c/u')->money('USD')->alignCenter(),
                TextColumn::make('max_messages_per_month')->label('Mensajes/mes')->numeric()->alignCenter(),
                TextColumn::make('modes')->label('Rubros')->badge()->placeholder('Todos')
                    ->formatStateUsing(fn ($state) => BookingMode::tryFrom($state)?->getLabel() ?? $state),
                IconColumn::make('allows_deposits')->label('Anticipos')->boolean()->alignCenter(),
                TextColumn::make('businesses_count')->label('Negocios')->counts('businesses')->alignCenter(),
                ToggleColumn::make('is_featured')->label('Destacado'),
                ToggleColumn::make('is_active')->label('Activo'),
            ])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManagePlans::route('/')];
    }
}
