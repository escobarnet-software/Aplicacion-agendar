<?php

namespace App\Livewire\Booking;

use App\Actions\CancelAppointment;
use App\Actions\ConfirmAppointment;
use App\Actions\RescheduleAppointment;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Services\AuditLogger;
use App\Services\AvailabilityService;
use App\Support\CurrentBusiness;
use Carbon\CarbonImmutable;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Component;

/** El cliente ve, confirma, cancela o cambia la hora de su cita con el token de su enlace. */
#[Layout('layouts.booking')]
class ManageAppointment extends Component
{
    #[Locked]
    public string $token;

    public bool $rescheduling = false;

    public ?string $date = null;

    public ?string $notice = null;

    public function mount(string $token): void
    {
        abort_unless(preg_match('/^[A-Za-z0-9]{40}$/', $token), 404);
        $this->token = $token;
        abort_unless($this->appointment, 404);
    }

    public function boot(): void
    {
        if (isset($this->token) && $this->appointment) {
            app(CurrentBusiness::class)->set($this->appointment->business);
        }
    }

    #[Computed]
    public function appointment(): ?Appointment
    {
        return Appointment::withoutGlobalScopes()
            ->with(['business', 'service', 'staff', 'customer'])
            ->where('public_token', $this->token)
            ->first();
    }

    #[Computed]
    public function days(): array
    {
        $a = $this->appointment;

        return app(AvailabilityService::class)->availableDays($a->business, $a->service, $a->staff, now($a->business->timezone), 21);
    }

    #[Computed]
    public function timeSlots(): array
    {
        if (! $this->date) {
            return [];
        }

        $a = $this->appointment;

        return app(AvailabilityService::class)->slotsForDay($a->business, $a->service, $a->staff, $this->date);
    }

    public function confirm(): void
    {
        app(ConfirmAppointment::class)->handle($this->appointment, 'enlace');
        unset($this->appointment);
        $this->notice = '¡Gracias! Su cita quedó confirmada.';
    }

    public function cancel(): void
    {
        if (! $this->appointment->canBeChangedByCustomer()) {
            return;
        }

        app(CancelAppointment::class)->handle($this->appointment, 'enlace', 'Cancelada por el cliente desde su enlace');
        unset($this->appointment);
        $this->notice = 'Su cita fue cancelada. Si lo desea, puede reservar otra.';
    }

    public function startReschedule(): void
    {
        if (! $this->appointment->canBeChangedByCustomer()) {
            return;
        }

        $this->rescheduling = true;
        $this->date = array_key_first($this->days);
    }

    public function selectDate(string $date): void
    {
        if (array_key_exists($date, $this->days)) {
            $this->date = $date;
            unset($this->timeSlots);
        }
    }

    public function reschedule(string $time): void
    {
        $a = $this->appointment;

        if (! $a->canBeChangedByCustomer() || ! collect($this->timeSlots)->firstWhere('time', $time)) {
            return;
        }

        try {
            app(RescheduleAppointment::class)->handle(
                $a,
                CarbonImmutable::parse("{$this->date} {$time}", $a->business->timezone),
                enforceBookingRules: true,
            );
        } catch (SlotUnavailableException|BusinessReadOnlyException $e) {
            unset($this->timeSlots);
            $this->addError('slot', $e->getMessage());

            return;
        }

        app(AuditLogger::class)->log('cita.reprogramada_por_cliente', $a, [], $a->business);

        unset($this->appointment, $this->days, $this->timeSlots);
        $this->rescheduling = false;
        $this->notice = 'Listo, cambiamos su cita al nuevo horario.';
    }

    public function render()
    {
        $a = $this->appointment;

        return view('livewire.booking.manage-appointment')
            ->title('Mi cita en '.$a->business->name)
            ->layoutData(['business' => $a->business, 'noindex' => true, 'description' => 'Detalle de su cita.']);
    }
}
