<?php

namespace App\Notifications;

use App\Filament\App\Resources\Orders\OrderResource;
use App\Models\Order;
use Filament\Actions\Action;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Notifications\Notification;

class NewOrder extends Notification
{
    public function __construct(public Order $order) {}

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toDatabase(object $notifiable): array
    {
        $o = $this->order->loadMissing(['customer', 'business']);
        $p = $o->localPickup();

        return FilamentNotification::make()
            ->title("Nuevo pedido {$o->code}: {$o->customer->name}")
            ->body('Recoge '.$p->format('g:i').' '.($p->hour < 12 ? 'a. m.' : 'p. m.').' · $'.number_format((float) $o->total, 2).'. Confírmelo o cancélelo.')
            ->icon('heroicon-o-shopping-bag')
            ->warning()
            ->actions([
                Action::make('ver')->label('Revisar pedido')->button()->markAsRead()
                    ->url(OrderResource::getUrl('view', ['record' => $o], tenant: $o->business, panel: 'app')),
            ])
            ->getDatabaseMessage();
    }
}
