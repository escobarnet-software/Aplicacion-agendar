<?php

namespace App\Filament\Admin\Resources\MessagePacks;

use App\Filament\Admin\Resources\MessagePacks\Pages\ManageMessagePacks;
use App\Models\MessagePack;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Paquetes de mensajes extra: cantidad, precio y vigencia, editables. */
class MessagePackResource extends Resource
{
    protected static ?string $model = MessagePack::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftEllipsis;

    protected static string|UnitEnum|null $navigationGroup = 'Facturación';

    protected static ?string $modelLabel = 'paquete de mensajes';

    protected static ?string $pluralModelLabel = 'paquetes de mensajes';

    protected static ?string $slug = 'paquetes-mensajes';

    protected static ?int $navigationSort = 20;

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->label('Nombre')->required()->maxLength(60),
            TextInput::make('messages')->label('Mensajes')->numeric()->minValue(1)->required(),
            TextInput::make('price')->label('Precio')->prefix('$')->numeric()->minValue(0)->required(),
            TextInput::make('valid_days')->label('Vigencia (días)')->numeric()->minValue(1)->default(90)->required()
                ->helperText('Desde la compra. Los mensajes del plan se usan primero.'),
            TextInput::make('sort_order')->label('Orden')->numeric()->default(0),
            Toggle::make('is_active')->label('A la venta')->default(true),
        ])->columns(2);
    }

    public static function table(Table $table): Table
    {
        $cost = (float) config('whatsapp.cost_per_message');

        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->columns([
                TextColumn::make('name')->label('Paquete')->weight('medium'),
                TextColumn::make('messages')->label('Mensajes')->numeric()->alignEnd(),
                TextColumn::make('price')->label('Precio')->money('USD')->alignEnd(),
                TextColumn::make('per_message')->label('Por mensaje')->state(fn (MessagePack $r) => '$'.number_format($r->pricePerMessage(), 4))->alignEnd(),
                TextColumn::make('margin')->label('Ganancia estimada')->alignEnd()
                    ->state(function (MessagePack $r) use ($cost) {
                        $c = $r->messages * $cost;
                        $m = (float) $r->price - $c;

                        return '$'.number_format($m, 2).' ('.((float) $r->price > 0 ? round($m / (float) $r->price * 100) : 0).' %)';
                    })
                    ->color(fn (MessagePack $r) => (float) $r->price > $r->messages * $cost ? 'success' : 'danger'),
                TextColumn::make('valid_days')->label('Vigencia')->suffix(' días')->alignCenter(),
                ToggleColumn::make('is_active')->label('A la venta'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ManageMessagePacks::route('/')];
    }
}
