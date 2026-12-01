<?php

namespace App\Jobs;

use App\Enums\BookingMode;
use App\Mail\ReceiptMail;
use App\Models\Appointment;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Mail;

/**
 * Comprobantes por correo al cliente.
 * Eventos de reservas: solicitada | confirmada | cancelada. De pedidos: recibido | confirmado | listo | cancelado.
 */
class SendReceiptEmail implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public string $kind, public int $id, public string $event) {}

    public static function forAppointment(Appointment $a, string $event): void
    {
        static::dispatch('cita', $a->id, $event)->afterCommit();
    }

    public static function forOrder(Order $o, string $event): void
    {
        static::dispatch('pedido', $o->id, $event)->afterCommit();
    }

    public function handle(): void
    {
        $mail = $this->kind === 'pedido' ? $this->orderMail() : $this->appointmentMail();

        if ($mail) {
            Mail::to($mail[0])->send($mail[1]);
        }
    }

    /** @return array{0:string,1:ReceiptMail}|null */
    protected function appointmentMail(): ?array
    {
        $a = Appointment::withoutGlobalScopes()->with(['business', 'service', 'staff', 'customer.clientAccount'])->find($this->id);
        $to = $a?->customer?->clientAccount?->email ?: $a?->customer?->email;

        if (! $a || ! $to) {
            return null;
        }

        $b = $a->business;
        $mode = $b->mode();
        $noun = $mode->bookingNoun();
        $tz = $b->timezone;
        $fmt = fn ($d) => ucfirst($d->setTimezone($tz)->locale('es')->translatedFormat('l j \d\e F \d\e Y, g:i A'));

        $rows = [['Negocio', $b->name], [$mode->offeringLabel(), $a->service->name]];
        if ($mode === BookingMode::Stays) {
            $rows[] = ['Entrada', $fmt($a->starts_at)];
            $rows[] = ['Salida', $fmt($a->ends_at)];
        } else {
            $rows[] = ['Fecha y hora', $fmt($a->starts_at)];
        }
        if ($a->party_size) {
            $rows[] = [$mode === BookingMode::Stays ? 'Huéspedes' : 'Personas', (string) $a->party_size];
        }
        if ($mode === BookingMode::Appointments || $mode === BookingMode::Spaces) {
            $rows[] = [$mode === BookingMode::Spaces ? 'Espacio' : 'Con', $a->staff->name];
        }
        if ((float) $a->price > 0) {
            $rows[] = ['Precio', '$'.number_format((float) $a->price, 2)];
        }
        if ((float) $a->deposit_amount > 0) {
            $rows[] = ['Anticipo', '$'.number_format((float) $a->deposit_amount, 2).' ('.match ($a->deposit_status) {
                'pagado' => 'pagado', 'reportado' => 'en revisión', default => 'pendiente'
            }.')'];
        }
        $rows[] = ['Estado', $a->status->clientLabel()];
        $rows[] = ['N.º de '.$noun, strtoupper(substr($a->public_token, 0, 8))];

        [$subject, $heading, $intro, $note] = match ($this->event) {
            'solicitada' => ["Recibimos su solicitud de {$noun} en {$b->name}", 'Solicitud recibida', "{$b->name} recibió su solicitud. Todavía no está confirmada: le avisaremos cuando la confirmen.", (float) $a->deposit_amount > 0 ? 'Para apartar su lugar, pague el anticipo y escriba el número de comprobante en «Ver detalle».' : null],
            'confirmada' => ["Su {$noun} en {$b->name} está confirmada", ucfirst($noun).' confirmada', "{$b->name} confirmó su {$noun}. ¡Le esperamos!", $b->address ? 'Dirección: '.$b->address : null],
            default => ["Su {$noun} en {$b->name} fue cancelada", ucfirst($noun).' cancelada', "Su {$noun} quedó cancelada.".($a->cancel_reason ? ' Motivo: '.$a->cancel_reason.'.' : ''), null],
        };

        return [$to, new ReceiptMail($subject, $heading, $intro, $rows, $a->manageUrl(), $b->name, note: $note)];
    }

    /** @return array{0:string,1:ReceiptMail}|null */
    protected function orderMail(): ?array
    {
        $o = Order::withoutGlobalScopes()->with(['business', 'items', 'customer.clientAccount'])->find($this->id);
        $to = $o?->customer?->clientAccount?->email ?: $o?->customer?->email;

        if (! $o || ! $to) {
            return null;
        }

        $b = $o->business;
        $money = fn ($v) => '$'.number_format((float) $v, 2);
        $rows = [['Negocio', $b->name], ['Pedido', $o->code], ['Recoge', ucfirst($o->localPickup()->locale('es')->translatedFormat('l j \d\e F, g:i A'))], ['Estado', $o->status->clientLabel()]];
        $items = $o->items->map(fn ($i) => [$i->quantity.'× '.$i->name, $money($i->subtotal())])->all();

        [$subject, $heading, $intro] = match ($this->event) {
            'recibido' => ["Recibimos su pedido {$o->code} en {$b->name}", 'Pedido recibido', 'Todavía no está confirmado: le avisaremos cuando lo acepten.'],
            'confirmado' => ["Su pedido {$o->code} está confirmado", 'Pedido confirmado', 'Lo estamos preparando para la hora que eligió.'],
            'listo' => ["Su pedido {$o->code} está listo", '¡Su pedido está listo!', "Puede pasar a recogerlo a {$b->name}."],
            default => ["Su pedido {$o->code} fue cancelado", 'Pedido cancelado', 'Su pedido quedó cancelado.'],
        };

        return [$to, new ReceiptMail($subject, $heading, $intro, $rows, $o->manageUrl(), $b->name, $items, $money($o->total))];
    }
}
