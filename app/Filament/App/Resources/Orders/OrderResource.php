<?php

namespace App\Filament\App\Resources\Orders;

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Filament\App\Resources\Orders\Pages\CreateOrder;
use App\Filament\App\Resources\Orders\Pages\ListOrders;
use App\Filament\App\Resources\Orders\Pages\ViewOrder;
use App\Models\Business;
use App\Models\Order;
use App\Support\Phone;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

/** Pedidos para recoger: por confirmar → en preparación → listo → entregado. */
class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedShoppingBag;

    protected static string|UnitEnum|null $navigationGroup = 'Agenda';

    protected static ?string $modelLabel = 'pedido';

    protected static ?string $pluralModelLabel = 'pedidos';

    protected static ?string $navigationLabel = 'Pedidos';

    protected static ?string $slug = 'pedidos';

    protected static ?int $navigationSort = 5;

    public static function canAccess(): bool
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Business && $tenant->acceptsOrders() && ! auth()->user()?->isProfessional();
    }

    public static function getNavigationBadge(): ?string
    {
        $n = Order::where('status', OrderStatus::Received)->where('pickup_at', '>=', now()->subHours(2))->count();

        return $n ? (string) $n : null;
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pedidos esperando que usted los confirme';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Pedido')->columns(['default' => 2, 'md' => 4])->schema([
                TextEntry::make('code')->label('Código')->weight('bold'),
                TextEntry::make('status')->label('Estado')->badge(),
                TextEntry::make('pickup_at')->label('Recoge')->dateTime('l d \d\e F, g:i A'),
                TextEntry::make('total')->label('Total')->money('USD'),
                TextEntry::make('customer.name')->label('Cliente'),
                TextEntry::make('customer.phone')->label('WhatsApp')->formatStateUsing(fn ($state) => Phone::display($state))
                    ->url(fn (Order $r) => 'https://wa.me/'.Phone::forWhatsapp($r->customer->phone), true)->color('primary'),
                TextEntry::make('deposit_status')->label('Anticipo')->badge()->visible(fn (Order $r) => (float) $r->deposit_amount > 0)
                    ->state(fn (Order $r) => '$'.number_format((float) $r->deposit_amount, 2).' · '.match ($r->deposit_status) {
                        'pagado' => 'pagado', 'reportado' => 'reportado (ref. '.$r->deposit_reference.')', default => 'pendiente'
                    })
                    ->color(fn (Order $r) => match ($r->deposit_status) {
                        'pagado' => 'success', 'reportado' => 'warning', default => 'danger'
                    }),
                TextEntry::make('notes')->label('Notas')->placeholder('Sin notas')->columnSpanFull(),
            ]),
            Section::make('Productos')->schema([
                RepeatableEntry::make('items')->hiddenLabel()->columns(4)->schema([
                    TextEntry::make('quantity')->label('Cant.'),
                    TextEntry::make('name')->label('Producto')->columnSpan(2),
                    TextEntry::make('unit_price')->label('Precio')->money('USD'),
                ]),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('pickup_at')
            ->columns([
                TextColumn::make('code')->label('Código')->weight('bold')->searchable(),
                TextColumn::make('pickup_at')->label('Recoge')->dateTime('D d/m · g:i A')->sortable(),
                TextColumn::make('customer.name')->label('Cliente')->searchable()
                    ->description(fn (Order $r) => Phone::display($r->customer->phone)),
                TextColumn::make('items_summary')->label('Pedido')->wrap()
                    ->state(fn (Order $r) => $r->items->map(fn ($i) => $i->quantity.'× '.$i->name)->implode(', ')),
                TextColumn::make('total')->label('Total')->money('USD')->alignEnd(),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->recordActions([static::actions()])
            ->recordUrl(fn (Order $r) => static::getUrl('view', ['record' => $r]))
            ->emptyStateIcon(Heroicon::OutlinedShoppingBag)
            ->emptyStateHeading('No hay pedidos en esta vista')
            ->emptyStateDescription('Comparta su enlace para que sus clientes pidan para recoger.');
    }

    public static function actions(): ActionGroup
    {
        return ActionGroup::make(static::actionList())->label('Acciones')->icon(Heroicon::OutlinedEllipsisVertical);
    }

    /** @return array<int, Action> */
    public static function actionList(): array
    {
        $move = fn (string $name, string $label, OrderStatus $to, array $from, string $color, $icon, string $done) => Action::make($name)
            ->label($label)->color($color)->icon($icon)
            ->visible(fn (Order $record) => in_array($record->status, $from, true))
            ->action(function (Order $record) use ($to, $done) {
                PlaceOrder::transition($record, $to);
                Notification::make()->success()->title($done)->send();
            });

        return [
            $move('confirm', 'Confirmar pedido', OrderStatus::Confirmed, [OrderStatus::Received], 'success', Heroicon::OutlinedCheckCircle, 'Pedido confirmado: le avisamos al cliente'),
            $move('ready', 'Marcar como listo', OrderStatus::Ready, [OrderStatus::Received, OrderStatus::Confirmed], 'success', Heroicon::OutlinedBellAlert, 'Le avisamos al cliente que ya puede recoger'),
            $move('delivered', 'Entregado', OrderStatus::Delivered, [OrderStatus::Confirmed, OrderStatus::Ready], 'gray', Heroicon::OutlinedCheckBadge, 'Pedido entregado'),
            Action::make('depositPaid')->label('Anticipo recibido')->icon(Heroicon::OutlinedBanknotes)->color('success')
                ->visible(fn (Order $record) => (float) $record->deposit_amount > 0 && $record->deposit_status !== 'pagado')
                ->action(fn (Order $record) => $record->forceFill(['deposit_status' => 'pagado'])->save()),
            Action::make('whatsapp')->label('Escribir por WhatsApp')->icon(Heroicon::OutlinedChatBubbleLeftRight)->color('success')
                ->url(fn (Order $record) => 'https://wa.me/'.Phone::forWhatsapp($record->customer->phone), true),
            $move('cancel', 'Cancelar pedido', OrderStatus::Cancelled, [OrderStatus::Received, OrderStatus::Confirmed, OrderStatus::Ready], 'gray', Heroicon::OutlinedXCircle, 'Pedido cancelado'),
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/nuevo'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
