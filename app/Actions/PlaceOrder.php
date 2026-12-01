<?php

namespace App\Actions;

use App\Enums\MessageTemplate;
use App\Enums\OrderStatus;
use App\Enums\UserRole;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Jobs\SendOrderMessage;
use App\Jobs\SendReceiptEmail;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\NewOrder;
use App\Services\OrderService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Crea un pedido para recoger. Lo que pide el cliente queda «por confirmar»; lo que anota el negocio, confirmado. */
class PlaceOrder
{
    public const MAX_QTY = 20;

    public function __construct(protected OrderService $orders) {}

    /** @param  array<int, int>  $items  product_id => cantidad */
    public function handle(Business $business, Customer $customer, array $items, CarbonImmutable $pickup, ?string $notes = null, bool $byBusiness = false): Order
    {
        if (! $business->isWritable()) {
            throw new BusinessReadOnlyException;
        }

        $items = array_filter(array_map('intval', $items), fn ($q) => $q > 0);
        if ($items === []) {
            throw new InvalidArgumentException('Agregue al menos un producto a su pedido.');
        }

        $products = Product::withoutGlobalScopes()->where('business_id', $business->id)->where('is_active', true)
            ->whereIn('id', array_keys($items))->get()->keyBy('id');

        if ($products->count() !== count($items)) {
            throw new InvalidArgumentException('Uno de los productos ya no está disponible. Revise su pedido.');
        }

        $order = DB::transaction(function () use ($business, $customer, $items, $products, $pickup, $notes, $byBusiness) {
            // Serializa pedidos del negocio para respetar el cupo por horario.
            Business::whereKey($business->id)->lockForUpdate()->first();

            if (! $this->orders->slotIsOpen($business, $pickup, ! $byBusiness)) {
                throw new SlotUnavailableException('Esa hora ya se llenó. Elija otra hora para recoger.');
            }

            $total = 0.0;
            foreach ($items as $id => $qty) {
                $total += (float) $products[$id]->price * min($qty, self::MAX_QTY);
            }
            $deposit = $byBusiness ? 0.0 : $business->depositFor($total);

            $order = Order::withoutGlobalScopes()->create([
                'business_id' => $business->id,
                'customer_id' => $customer->id,
                'pickup_at' => $pickup,
                'status' => $byBusiness ? OrderStatus::Confirmed : OrderStatus::Received,
                'confirmed_at' => $byBusiness ? now() : null,
                'source' => $byBusiness ? 'panel' : 'pagina_publica',
                'total' => round($total, 2),
                'notes' => $notes,
                'deposit_amount' => $deposit > 0 ? $deposit : null,
                'deposit_status' => $deposit > 0 ? 'pendiente' : null,
            ]);

            foreach ($items as $id => $qty) {
                $order->items()->create([
                    'product_id' => $id,
                    'name' => $products[$id]->name,
                    'unit_price' => $products[$id]->price,
                    'quantity' => min($qty, self::MAX_QTY),
                ]);
            }

            return $order;
        });

        SendOrderMessage::dispatch($order->id, $byBusiness ? MessageTemplate::OrderConfirmed : MessageTemplate::OrderReceived)->afterCommit();
        SendReceiptEmail::forOrder($order, $byBusiness ? 'confirmado' : 'recibido');

        if (! $byBusiness) {
            try {
                User::where('business_id', $business->id)->where('is_active', true)
                    ->whereIn('role', [UserRole::Owner->value, UserRole::Receptionist->value])
                    ->get()->each(fn (User $u) => $u->notify(new NewOrder($order)));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return $order;
    }

    /** Cambia el estado y avisa al cliente cuando corresponde. */
    public static function transition(Order $order, OrderStatus $to): Order
    {
        $order->forceFill(array_filter([
            'status' => $to,
            'confirmed_at' => $to === OrderStatus::Confirmed ? now() : null,
            'ready_at' => $to === OrderStatus::Ready ? now() : null,
            'cancelled_at' => $to === OrderStatus::Cancelled ? now() : null,
        ], fn ($v) => $v !== null))->save();

        $template = match ($to) {
            OrderStatus::Confirmed => MessageTemplate::OrderConfirmed,
            OrderStatus::Ready => MessageTemplate::OrderReady,
            default => null,
        };

        if ($template) {
            SendOrderMessage::dispatch($order->id, $template)->afterCommit();
        }

        $event = match ($to) {
            OrderStatus::Confirmed => 'confirmado',
            OrderStatus::Ready => 'listo',
            OrderStatus::Cancelled => 'cancelado',
            default => null,
        };
        if ($event) {
            SendReceiptEmail::forOrder($order, $event);
        }

        return $order;
    }
}
