<?php

namespace App\Livewire\Booking;

use App\Actions\BookStay;
use App\Enums\AppointmentSource;
use App\Enums\BookingMode;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Livewire\Booking\Concerns\ClientAccountForm;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Service;
use App\Services\BookingGuard;
use App\Services\StayAvailability;
use App\Support\CurrentBusiness;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** Hospedaje: entrada, salida y huéspedes → tipo de habitación → datos → solicitud. */
#[Layout('layouts.booking')]
class StayBooking extends Component
{
    use ClientAccountForm;

    #[Locked]
    public int $businessId;

    public string $step = 'dates';

    public ?string $checkin = null;

    public ?string $checkout = null;

    public int $guests = 2;

    public ?int $roomTypeId = null;

    public string $notes = '';

    public string $website = '';

    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public ?string $bookedToken = null;

    public function mount(string $slug): void
    {
        $business = Business::where('slug', $slug)->firstOrFail();
        abort_unless($business->mode() === BookingMode::Stays, 404);

        $this->businessId = $business->id;
        $this->startedAt = now()->timestamp;
        $today = now($business->timezone)->toImmutable();
        $this->checkin = $today->addDay()->toDateString();
        $this->checkout = $today->addDays(2)->toDateString();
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

    public function maxGuests(): int
    {
        return max(1, (int) $this->business->staff()->withoutGlobalScopes()->where('is_active', true)->max('capacity') ?: 4);
    }

    public function nights(): int
    {
        return $this->checkin && $this->checkout ? app(StayAvailability::class)->nights($this->checkin, $this->checkout) : 0;
    }

    #[Computed]
    public function options(): Collection
    {
        return app(StayAvailability::class)->options($this->business, $this->checkin, $this->checkout, $this->guests);
    }

    #[Computed]
    public function roomType(): ?Service
    {
        return $this->roomTypeId ? Service::find($this->roomTypeId) : null;
    }

    public function search(): void
    {
        $this->guests = max(1, min($this->guests, $this->maxGuests()));

        if ($reason = app(StayAvailability::class)->validateDates($this->business, $this->checkin, $this->checkout)) {
            $this->addError('dates', $reason);

            return;
        }

        unset($this->options);
        $this->step = 'room';
    }

    public function selectRoomType(int $id): void
    {
        if (! $this->options->first(fn ($o) => $o['service']->id === $id)) {
            return;
        }

        $this->roomTypeId = $id;
        $this->step = 'details';
    }

    public function back(): void
    {
        $this->step = match ($this->step) {
            'details' => 'room',
            default => 'dates',
        };
    }

    public function book(BookStay $booking): void
    {
        if ($this->website !== '' || now()->timestamp - $this->startedAt < 3) {
            $this->addError('form', 'No pudimos procesar su reserva. Intente de nuevo.');

            return;
        }

        $key = 'booking-submit:'.request()->ip();
        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('form', 'Hizo muchos intentos seguidos. Espere un minuto.');

            return;
        }
        RateLimiter::hit($key, 60);

        $client = $this->client;
        if (! $client) {
            $this->addError('form', 'Para reservar necesita su cuenta con DUI. Créela o inicie sesión.');

            return;
        }

        if (! $client->isVerified()) {
            $this->addError('form', 'Active su cuenta con los códigos que le enviamos a su correo y a su WhatsApp.');

            return;
        }

        $this->validate(['notes' => ['nullable', 'string', 'max:300']]);
        [$start] = app(StayAvailability::class)->range($this->business, $this->checkin, $this->checkout);

        if ($reason = app(BookingGuard::class)->check($client, $this->business, $start)) {
            $this->addError('form', $reason);

            return;
        }

        $customer = Customer::withoutGlobalScopes()->firstOrNew(['business_id' => $this->businessId, 'phone' => $client->phone]);
        $customer->fill(['name' => $client->name, 'email' => $client->email, 'client_account_id' => $client->id]);
        $customer->whatsapp_consent_at ??= now();
        $customer->save();

        try {
            $a = $booking->handle($this->business, $this->roomType, $this->checkin, $this->checkout, $this->guests, $customer, AppointmentSource::PublicPage, $this->notes ?: null);
        } catch (SlotUnavailableException $e) {
            unset($this->options);
            $this->step = 'room';
            $this->addError('form', $e->getMessage());

            return;
        } catch (BusinessReadOnlyException) {
            $this->addError('form', 'Este negocio no está recibiendo reservas en línea por ahora.');

            return;
        }

        $this->bookedToken = $a->public_token;
        $this->step = 'done';
    }

    #[Computed]
    public function booked(): ?Appointment
    {
        return $this->bookedToken ? Appointment::with(['service', 'staff', 'customer'])->where('public_token', $this->bookedToken)->first() : null;
    }

    public function render()
    {
        return view('livewire.booking.stay-booking')
            ->title($this->business->name.' — Reservar hospedaje')
            ->layoutData(['business' => $this->business, 'description' => 'Reserve su estadía en '.$this->business->name.'.']);
    }
}
