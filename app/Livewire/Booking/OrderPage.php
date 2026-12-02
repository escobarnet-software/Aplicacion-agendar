<?php

namespace App\Livewire\Booking;

use App\Actions\PlaceOrder;
use App\Enums\OrderStatus;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Livewire\Booking\Concerns\ClientAccountForm;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Services\OrderService;
use App\Support\CurrentBusiness;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use InvalidArgumentException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Pedido para recoger: menú → hora → datos → pedido enviado. */
#[Layout('layouts.booking')]
class OrderPage extends Component
{
    use ClientAccountForm;

    /** Pedidos activos que una cuenta puede tener a la vez en un negocio. */
    public const MAX_ACTIVE_ORDERS = 3;

    #[Locked]
    public int $businessId;

    public string $step = 'menu';

    /** @var array<int, int> product_id => cantidad */
    public array $cart = [];

    public ?string $date = null;

    public ?string $time = null;

    public string $notes = '';

    public string $website = '';

    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public ?string $orderToken = null;

    public function mount(string $slug): void
    {
        $business = Business::where('slug', $slug)->firstOrFail();
        abort_unless($business->acceptsOrders(), 404);
        $this->businessId = $business->id;
        $this->startedAt = now()->timestamp;
        $this->boot();
    }

    public function boot(): void
    {
        if (isset($this->businessId)) {
            app(CurrentBusiness::class)->set($this->business);
        }
    }

    #[Computed(persist: false)]
    public function business(): Business
    {
        return Business::findOrFail($this->businessId);
    }

    #[Computed]
    public function products(): Collection
    {
        return Product::where('business_id', $this->businessId)->where('is_active', true)->orderBy('sort_order')->orderBy('name')->get();
    }

    public function total(): float
    {
        return round($this->products->sum(fn (Product $p) => (float) $p->price * ($this->cart[$p->id] ?? 0)), 2);
    }

    public function itemCount(): int
    {
        return array_sum($this->cart);
    }

    public function add(int $id): void
    {
        if ($this->products->firstWhere('id', $id) && ($this->cart[$id] ?? 0) < PlaceOrder::MAX_QTY) {
            $this->cart[$id] = ($this->cart[$id] ?? 0) + 1;
        }
    }

    public function remove(int $id): void
    {
        if (isset($this->cart[$id])) {
            $this->cart[$id]--;
            if ($this->cart[$id] <= 0) {
                unset($this->cart[$id]);
            }
        }
    }

    #[Computed]
    public function days(): array
    {
        return app(OrderService::class)->pickupDays($this->business);
    }

    #[Computed]
    public function pickupTimes(): array
    {
        return $this->date ? app(OrderService::class)->pickupSlots($this->business, $this->date) : [];
    }

    public function toPickup(): void
    {
        if ($this->itemCount() === 0) {
            $this->addError('cart', 'Agregue al menos un producto.');

            return;
        }

        $this->step = 'pickup';
        $this->date ??= array_key_first($this->days);
    }

    public function selectDate(string $date): void
    {
        if (array_key_exists($date, $this->days)) {
            $this->date = $date;
            $this->time = null;
            unset($this->pickupTimes);
        }
    }

    public function selectTime(string $time): void
    {
        if (collect($this->pickupTimes)->firstWhere('time', $time)) {
            $this->time = $time;
            $this->step = 'details';
        }
    }

    public function back(): void
    {
        $this->step = $this->step === 'details' ? 'pickup' : 'menu';
    }

    public function place(PlaceOrder $placer): void
    {
        if ($this->website !== '' || now()->timestamp - $this->startedAt < 3) {
            $this->addError('form', 'No pudimos procesar su pedido. Intente de nuevo.');

            return;
        }

        $key = 'order-submit:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('form', 'Hizo muchos intentos seguidos. Espere un minuto.');

            return;
        }
        RateLimiter::hit($key, 60);

        $client = $this->client;
        if (! $client) {
            $this->addError('form', 'Para pedir necesita una cuenta. Créela o entre con su correo.');

            return;
        }

        if (! $client->hasFullName()) {
            $this->addError('form', 'Antes de pedir, escriba su nombre completo (nombre y apellido) en «Perfil».');

            return;
        }

        if (! $client->isVerified()) {
            $this->addError('form', 'Active su cuenta con los códigos que le enviamos a su correo y a su WhatsApp.');

            return;
        }

        $this->validate(['notes' => ['nullable', 'string', 'max:300']]);

        $active = Order::withoutGlobalScopes()->where('business_id', $this->businessId)
            ->whereHas('customer', fn ($q) => $q->where('client_account_id', $client->id))
            ->whereIn('status', [OrderStatus::Received->value, OrderStatus::Confirmed->value, OrderStatus::Ready->value])
            ->count();

        if ($active >= self::MAX_ACTIVE_ORDERS) {
            $this->addError('form', "Ya tiene {$active} pedidos sin recoger en este negocio. Espere a recogerlos o cancele alguno.");

            return;
        }

        $customer = Customer::withoutGlobalScopes()->firstOrNew(['business_id' => $this->businessId, 'phone' => $client->phone]);
        if ($customer->blocked_at) {
            $this->addError('form', "{$this->business->name} no recibe pedidos en línea de su cuenta. Escríbales por WhatsApp.");

            return;
        }
        $customer->fill(['name' => $client->name, 'email' => $client->email, 'client_account_id' => $client->id]);
        $customer->whatsapp_consent_at ??= now();
        $customer->save();

        try {
            $order = $placer->handle($this->business, $customer, $this->cart,
                CarbonImmutable::parse("{$this->date} {$this->time}", $this->business->timezone), $this->notes ?: null);
        } catch (SlotUnavailableException $e) {
            $this->time = null;
            unset($this->pickupTimes, $this->days);
            $this->step = 'pickup';
            $this->addError('slot', $e->getMessage());

            return;
        } catch (InvalidArgumentException $e) {
            unset($this->products);
            $this->step = 'menu';
            $this->addError('cart', $e->getMessage());

            return;
        } catch (BusinessReadOnlyException) {
            $this->addError('form', 'Este negocio no está recibiendo pedidos en línea por ahora.');

            return;
        }

        $this->orderToken = $order->public_token;
        $this->cart = [];
        $this->step = 'done';
    }

    #[Computed]
    public function order(): ?Order
    {
        return $this->orderToken ? Order::with('items')->where('public_token', $this->orderToken)->first() : null;
    }

    public function render()
    {
        return view('livewire.booking.order-page')
            ->title($this->business->name.' — Pedir para recoger')
            ->layoutData(['business' => $this->business, 'description' => 'Pida en '.$this->business->name.' y pase a recoger.']);
    }
}
