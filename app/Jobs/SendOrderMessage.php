<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Enums\OrderStatus;
use App\Messaging\MessagingManager;
use App\Messaging\OutgoingTemplate;
use App\Models\MessageLog;
use App\Models\Order;
use App\Services\PlanLimitService;
use App\Support\CurrentBusiness;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Str;

/** Avisos de pedidos por WhatsApp: recibido, confirmado y listo para recoger. */
class SendOrderMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $orderId, public MessageTemplate $template) {}

    public function handle(MessagingManager $messaging, PlanLimitService $limits): void
    {
        $order = Order::withoutGlobalScopes()->with(['business', 'customer', 'items'])->find($this->orderId);

        if (! $order) {
            return;
        }

        $business = $order->business;

        app(CurrentBusiness::class)->runAs($business, function () use ($order, $business, $messaging, $limits) {
            $log = MessageLog::firstOrCreate(
                ['order_id' => $order->id, 'template' => $this->template->value, 'direction' => 'out'],
                ['business_id' => $business->id, 'customer_id' => $order->customer_id, 'channel' => 'whatsapp', 'to' => $order->customer->phone, 'status' => MessageStatus::Queued],
            );

            if ($log->status !== MessageStatus::Queued && $log->status !== MessageStatus::Failed) {
                return;
            }

            $skip = match (true) {
                ! $business->isWritable() => 'Suscripción vencida.',
                ! $order->customer->hasWhatsappConsent() => 'El cliente no autorizó mensajes por WhatsApp.',
                $order->status === OrderStatus::Cancelled => 'El pedido está cancelado.',
                default => null,
            };

            $channel = $messaging->channel('whatsapp');
            $skip ??= $channel->isAvailableFor($business) ? null : 'WhatsApp no está conectado.';

            if ($skip) {
                $log->update(['status' => MessageStatus::Skipped, 'error' => $skip]);

                return;
            }

            if ((int) $log->attempts === 0) {
                $charged = $limits->reserveMessage($business);
                if ($charged === null) {
                    $log->update(['status' => MessageStatus::BlockedByLimit, 'error' => 'Se acabaron los mensajes del plan y los paquetes extra.']);

                    return;
                }
                $log->charged_to = $charged;
            }

            $result = $channel->sendTemplate($business, $this->compose($order));
            $log->attempts++;
            $log->fill($result->ok
                ? ['status' => MessageStatus::Sent, 'provider_message_id' => $result->providerMessageId, 'estimated_cost' => $channel->estimatedCost(), 'error' => null]
                : ['status' => MessageStatus::Failed, 'error' => $result->error])->save();

            if (! $result->ok) {
                $limits->releaseMessage($business, $log->charged_to);
            }
        });
    }

    public function compose(Order $order): OutgoingTemplate
    {
        $b = $order->business;
        $first = Str::of($order->customer->name)->trim()->explode(' ')->first() ?: $order->customer->name;
        $p = $order->localPickup()->locale('es');
        $when = ($p->isToday() ? 'hoy' : $p->translatedFormat('l j \d\e F')).' a las '.$p->format('g:i').' '.($p->hour < 12 ? 'a. m.' : 'p. m.');
        $total = '$'.number_format((float) $order->total, 2);

        $text = match ($this->template) {
            MessageTemplate::OrderReceived => "Hola {$first}, {$b->name} recibió su pedido {$order->code} ({$total}) para recoger {$when}. Todavía NO está confirmado: le avisamos por aquí cuando lo acepten. Ver pedido: {$order->manageUrl()}",
            MessageTemplate::OrderConfirmed => "Hola {$first}, {$b->name} confirmó su pedido {$order->code}. Estará listo para recoger {$when}. Total: {$total}.",
            MessageTemplate::OrderReady => "¡Hola {$first}! Su pedido {$order->code} ya está listo en {$b->name}. Puede pasar a recogerlo.",
            default => throw new \InvalidArgumentException('Plantilla no soportada.'),
        };

        return new OutgoingTemplate(
            template: $this->template,
            to: $order->customer->phone,
            bodyParams: [$first, $b->name, $order->code, $when, $total],
            urlSuffix: $order->public_token,
            fallbackText: $text,
        );
    }
}
