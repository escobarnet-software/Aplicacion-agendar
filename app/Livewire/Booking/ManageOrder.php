<?php

namespace App\Livewire\Booking;

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\CurrentBusiness;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** El cliente ve el estado de su pedido, reporta su anticipo o lo cancela mientras no esté confirmado. */
#[Layout('layouts.booking')]
class ManageOrder extends Component
{
    #[Locked]
    public string $token;

    public string $depositReference = '';

    public ?string $notice = null;

    public function mount(string $token): void
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token), 404);
        $this->token = $token;
        abort_unless($this->order, 404);
    }

    public function boot(): void
    {
        if (isset($this->token) && $this->order) {
            app(CurrentBusiness::class)->set($this->order->business);
        }
    }

    #[Computed]
    public function order(): ?Order
    {
        return Order::withoutGlobalScopes()->with(['business', 'items', 'customer'])->where('public_token', $this->token)->first();
    }

    public function cancel(): void
    {
        if ($this->order->status !== OrderStatus::Received) {
            return;
        }

        PlaceOrder::transition($this->order, OrderStatus::Cancelled);
        unset($this->order);
        $this->notice = 'Su pedido fue cancelado.';
    }

    public function reportDeposit(): void
    {
        $o = $this->order;
        if ((float) $o->deposit_amount <= 0 || $o->deposit_status === 'pagado' || ! $o->status->isActive()) {
            return;
        }

        $this->validate(['depositReference' => ['required', 'string', 'min:3', 'max:120']], ['depositReference.required' => 'Escriba el número de comprobante.']);
        $o->forceFill(['deposit_status' => 'reportado', 'deposit_reference' => trim($this->depositReference)])->save();
        unset($this->order);
        $this->notice = 'Gracias. El negocio revisará su pago.';
    }

    public function render()
    {
        return view('livewire.booking.manage-order')
            ->title('Pedido '.$this->order->code)
            ->layoutData(['business' => $this->order->business, 'noindex' => true, 'description' => 'Estado de su pedido.']);
    }
}
