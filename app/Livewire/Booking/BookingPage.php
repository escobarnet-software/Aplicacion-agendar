<?php

namespace App\Livewire\Booking;

use App\Actions\BookAppointment;
use App\Enums\AppointmentSource;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\BookingSearch;
use App\Models\Business;
use App\Models\Service;
use App\Models\Staff;
use App\Rules\SalvadoranPhone;
use App\Services\AvailabilityService;
use App\Support\CurrentBusiness;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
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

    /** id del profesional o "any" */
    public ?string $staffChoice = null;

    public ?string $date = null;

    public ?string $chosenSlot = null;

    public string $name = '';

    public string $phone = '';

    public string $email = '';

    public bool $consent = true;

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
            ? app(AvailabilityService::class)->candidateStaff($this->service)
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
            $this->business, $this->service, $this->staff, now($tz), $horizon,
        );
    }

    #[Computed]
    public function timeSlots(): array
    {
        if (! $this->service || ! $this->date) {
            return [];
        }

        return app(AvailabilityService::class)->slotsForDay($this->business, $this->service, $this->staff, $this->date);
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
        $this->step = match ($this->step) {
            'details' => 'time',
            'time' => $this->staffOptions->count() > 1 ? 'staff' : 'service',
            'staff' => 'service',
            default => 'service',
        };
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

        $this->validate([
            'name' => ['required', 'string', 'min:3', 'max:120'],
            'phone' => ['required', new SalvadoranPhone],
            'email' => ['nullable', 'email', 'max:255'],
            'notes' => ['nullable', 'string', 'max:300'],
        ], [
            'name.required' => 'Escriba su nombre completo.',
            'name.min' => 'Escriba su nombre completo.',
            'email.email' => 'Escriba un correo válido, con @, o déjelo vacío.',
        ]);

        if (! $this->chosenSlot || ! $this->service) {
            $this->step = 'time';

            return;
        }

        [$time, $staffId] = explode('|', $this->chosenSlot);
        $start = CarbonImmutable::parse("{$this->date} {$time}", $this->business->timezone);
        $staff = $this->staff ?? $this->staffOptions->firstWhere('id', (int) $staffId);

        try {
            $appointment = $booking->handle(
                business: $this->business,
                service: $this->service,
                staff: $staff,
                start: $start,
                customerData: [
                    'name' => trim($this->name),
                    'phone' => $this->phone,
                    'email' => $this->email ?: null,
                    'whatsapp_consent' => $this->consent,
                ],
                source: AppointmentSource::PublicPage,
                notes: $this->notes ?: null,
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
