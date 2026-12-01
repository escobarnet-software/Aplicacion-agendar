<?php

namespace App\Livewire\Booking;

use App\Actions\BookAppointment;
use App\Actions\LoginClientAccount;
use App\Actions\RegisterClientAccount;
use App\Enums\AppointmentSource;
use App\Enums\BookingMode;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\BookingSearch;
use App\Models\Business;
use App\Models\ClientAccount;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use App\Services\AvailabilityService;
use App\Services\BookingGuard;
use App\Support\CurrentBusiness;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * Página pública de reservas: servicio → profesional → día y hora → datos → confirmación.
 */
#[Layout('layouts.booking')]
class BookingPage extends Component
{
    #[Locked]
    public int $businessId;

    public string $step = 'service';

    public ?int $serviceId = null;

    /** Mesas: cuántas personas van. */
    public ?int $partySize = null;

    /** Mesas: ocasión (cumpleaños, aniversario…), opcional. */
    public string $occasion = '';

    /** id del profesional o "any" */
    public ?string $staffChoice = null;

    public ?string $date = null;

    public ?string $chosenSlot = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public bool $consent = true;

    /** register | login: formulario de cuenta en el paso de datos */
    public string $authMode = 'register';

    public string $dui = '';

    public string $password = '';

    public string $password_confirmation = '';

    public string $loginEmail = '';

    public string $loginPassword = '';

    public string $notes = '';

    /** Honeypot: los humanos no lo ven. */
    public string $website = '';

    #[Locked]
    public int $startedAt = 0;

    #[Locked]
    public ?string $bookedToken = null;

    public function mount(string $slug): void
    {
        $business = Business::where('slug', $slug)->firstOrFail();
        $this->businessId = $business->id;
        $this->startedAt = now()->timestamp;

        if (request()->query('desde') === 'app') {
            session(['from_client_app' => true]);
        }
        $this->boot();

        // Hospedaje y pedidos tienen su propia página.
        match ($business->mode()) {
            BookingMode::Stays => $this->redirectRoute('booking.stay', $business->slug),
            BookingMode::Orders => $this->redirectRoute('booking.order', $business->slug),
            BookingMode::Tables => $this->step = 'party',
            default => null,
        };
    }

    public function boot(): void
    {
        if (isset($this->businessId)) {
            app(CurrentBusiness::class)->set($this->business);
        }
    }

    public function mode(): BookingMode
    {
        return $this->business->mode();
    }

    /** Mesas: el cliente dice cuántas personas van. */
    public function selectParty(int $people): void
    {
        $max = (int) $this->business->setting('max_party_size', 10);

        if ($people < 1 || $people > $max) {
            return;
        }

        $this->partySize = $people;
        unset($this->staffOptions, $this->days, $this->timeSlots);

        if ($this->services->count() === 1) {
            $this->selectService($this->services->first()->id);

            return;
        }

        $this->step = 'service';
    }

    #[Computed(persist: false)]
    public function business(): Business
    {
        return Business::findOrFail($this->businessId);
    }

    public function isOpen(): bool
    {
        return $this->business->isWritable()
            && (bool) $this->business->setting('booking_enabled', true)
            && $this->services->isNotEmpty();
    }

    #[Computed]
    public function services(): Collection
    {
        return Service::where('business_id', $this->businessId)
            ->where('is_active', true)
            ->whereHas('staff', fn ($q) => $q->where('staff.is_active', true))
            ->orderBy('sort_order')
            ->get();
    }

    #[Computed]
    public function service(): ?Service
    {
        return $this->serviceId ? $this->services->firstWhere('id', $this->serviceId) : null;
    }

    #[Computed]
    public function staffOptions(): Collection
    {
        return $this->service
            ? app(AvailabilityService::class)->candidateStaff($this->service, null, $this->partySize)
            : collect();
    }

    #[Computed]
    public function staff(): ?Staff
    {
        return $this->staffChoice && $this->staffChoice !== 'any'
            ? $this->staffOptions->firstWhere('id', (int) $this->staffChoice)
            : null;
    }

    /** Próximos días con horarios disponibles (fecha => cantidad). */
    #[Computed]
    public function days(): array
    {
        if (! $this->service) {
            return [];
        }

        $tz = $this->business->timezone;
        $horizon = min(21, (int) $this->business->setting('max_days_ahead', 60) + 1);

        return app(AvailabilityService::class)->availableDays(
            $this->business, $this->service, $this->staff, now($tz), $horizon, $this->partySize,
        );
    }

    #[Computed]
    public function timeSlots(): array
    {
        if (! $this->service || ! $this->date) {
            return [];
        }

        return app(AvailabilityService::class)->slotsForDay($this->business, $this->service, $this->staff, $this->date, true, $this->partySize);
    }

    // ---- Pasos ----

    public function selectService(int $id): void
    {
        if (! $this->services->firstWhere('id', $id)) {
            return;
        }

        $this->serviceId = $id;
        $this->reset('staffChoice', 'date', 'chosenSlot');
        unset($this->service, $this->staffOptions, $this->days, $this->timeSlots);

        // Mesas: el cliente no elige mesa; se asigna la más pequeña donde caben.
        if ($this->mode() === BookingMode::Tables) {
            $this->staffChoice = 'any';
            $this->goToTime();

            return;
        }

        // Si solo un profesional da el servicio, se salta ese paso.
        if ($this->staffOptions->count() === 1) {
            $this->staffChoice = (string) $this->staffOptions->first()->id;
            $this->goToTime();

            return;
        }

        $this->step = 'staff';
    }

    public function selectStaff(string $choice): void
    {
        if ($choice !== 'any' && ! $this->staffOptions->firstWhere('id', (int) $choice)) {
            return;
        }

        $this->staffChoice = $choice;
        $this->reset('date', 'chosenSlot');
        unset($this->staff, $this->days, $this->timeSlots);
        $this->goToTime();
    }

    protected function goToTime(): void
    {
        $this->step = 'time';
        $this->date = array_key_first($this->days);
        unset($this->timeSlots);
        $this->trackSearch();
    }

    /** Registra qué día miró el cliente: alimenta el reporte de demanda. */
    protected function trackSearch(): void
    {
        if (! $this->date || ! $this->serviceId) {
            return;
        }

        try {
            BookingSearch::create([
                'business_id' => $this->businessId,
                'service_id' => $this->serviceId,
                'staff_id' => $this->staff?->id,
                'searched_date' => $this->date,
                'slots_available' => count($this->timeSlots),
                'session_hash' => hash('sha256', session()->getId()),
            ]);
        } catch (\Throwable) {
            // la estadística nunca debe interrumpir una reserva
        }
    }

    public function selectDate(string $date): void
    {
        if (! array_key_exists($date, $this->days)) {
            return;
        }

        $this->date = $date;
        $this->chosenSlot = null;
        unset($this->timeSlots);
        $this->trackSearch();
    }

    public function selectSlot(string $time): void
    {
        $slot = collect($this->timeSlots)->firstWhere('time', $time);

        if (! $slot) {
            return;
        }

        $this->chosenSlot = $slot['time'].'|'.$slot['staff_id'];
        $this->step = 'details';
    }

    public function back(): void
    {
        $tables = $this->mode() === BookingMode::Tables;

        $this->step = match ($this->step) {
            'details' => 'time',
            'time' => $tables ? ($this->services->count() > 1 ? 'service' : 'party') : ($this->staffOptions->count() > 1 ? 'staff' : 'service'),
            'staff' => 'service',
            'service' => $tables ? 'party' : 'service',
            default => $tables ? 'party' : 'service',
        };
    }

    #[Computed]
    public function client(): ?ClientAccount
    {
        return Auth::guard('client')->user();
    }

    public function registerClient(RegisterClientAccount $register): void
    {
        if (RateLimiter::tooManyAttempts('client-register:'.request()->ip(), 5)) {
            $this->addError('email', 'Demasiados intentos. Espere unos minutos.');

            return;
        }
        RateLimiter::hit('client-register:'.request()->ip(), 600);

        $register->handle([
            'name' => $this->name, 'dui' => $this->dui, 'phone' => $this->phone, 'email' => $this->email,
            'password' => $this->password, 'password_confirmation' => $this->password_confirmation,
        ]);

        $this->reset('password', 'password_confirmation');
        unset($this->client);
    }

    /** Entra con teléfono o DUI ($loginEmail guarda ese dato por compatibilidad). */
    public function loginClient(LoginClientAccount $login): void
    {
        if ($error = $login->handle($this->loginEmail, $this->loginPassword)) {
            $this->addError('loginEmail', $error);
            $this->reset('loginPassword');

            return;
        }

        $this->reset('loginPassword');
        unset($this->client);
    }

    public function logoutClient(): void
    {
        Auth::guard('client')->logout();
        unset($this->client);
    }

    public function book(BookAppointment $booking): void
    {
        // Honeypot y trampa de tiempo: un bot llena todo en menos de 3 segundos.
        if ($this->website !== '' || now()->timestamp - $this->startedAt < 3) {
            $this->addError('form', 'No pudimos procesar su reserva. Intente de nuevo.');

            return;
        }

        $key = 'booking-submit:'.request()->ip();

        if (RateLimiter::tooManyAttempts($key, 6)) {
            $this->addError('form', 'Hizo muchos intentos seguidos. Espere un minuto e intente otra vez.');

            return;
        }

        RateLimiter::hit($key, 60);

        $client = $this->client;

        if (! $client) {
            $this->addError('form', 'Para reservar necesita su cuenta con DUI. Créela o inicie sesión.');

            return;
        }

        $this->validate(['notes' => ['nullable', 'string', 'max:300'], 'occasion' => ['nullable', 'in:Cumpleaños,Aniversario,Negocios,Cita romántica,Otra']]);

        if (! $this->chosenSlot || ! $this->service) {
            $this->step = 'time';

            return;
        }

        [$time, $staffId] = explode('|', $this->chosenSlot);
        $start = CarbonImmutable::parse("{$this->date} {$time}", $this->business->timezone);

        // Reglas contra reservas a lo loco (bloqueos, límites, pausas). Ver App\Services\BookingGuard.
        if ($reason = app(BookingGuard::class)->check($client, $this->business, $start)) {
            $this->addError('form', $reason);

            return;
        }
        $staff = $this->staff ?? $this->staffOptions->firstWhere('id', (int) $staffId);

        $customer = Customer::withoutGlobalScopes()->firstOrNew(['business_id' => $this->businessId, 'phone' => $client->phone]);
        $customer->fill(['name' => $client->name, 'email' => $client->email, 'client_account_id' => $client->id]);
        if ($this->consent && ! $customer->whatsapp_consent_at) {
            $customer->whatsapp_consent_at = now();
        }
        $customer->save();

        try {
            $appointment = $booking->handle(
                business: $this->business,
                service: $this->service,
                staff: $staff,
                start: $start,
                customerData: [],
                source: AppointmentSource::PublicPage,
                notes: $this->notes ?: null,
                customer: $customer,
                partySize: $this->partySize,
                details: array_filter(['occasion' => $this->occasion ?: null]),
            );
        } catch (SlotUnavailableException $e) {
            $this->chosenSlot = null;
            unset($this->timeSlots, $this->days);
            $this->step = 'time';
            $this->addError('slot', $e->getMessage());

            return;
        } catch (BusinessReadOnlyException) {
            $this->addError('form', 'Este negocio no está recibiendo reservas en línea por ahora.');

            return;
        }

        $this->bookedToken = $appointment->public_token;
        $this->step = 'done';
    }

    #[Computed]
    public function booked(): ?Appointment
    {
        return $this->bookedToken
            ? Appointment::with(['service', 'staff', 'customer'])->where('public_token', $this->bookedToken)->first()
            : null;
    }

    public function render()
    {
        return view('livewire.booking.booking-page')
            ->title($this->business->name.' — Reservar cita')
            ->layoutData([
                'business' => $this->business,
                'description' => 'Reserve su cita en '.$this->business->name.' en línea, a cualquier hora.',
            ]);
    }
}
