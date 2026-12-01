<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Service;
use App\Models\Staff;
use App\Models\TimeOff;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Hospedaje: una habitación está libre si ninguna reserva activa se cruza
 * entre la hora de entrada (check-in) y la de salida (check-out).
 * Así, quien sale a las 12:00 deja libre la habitación para quien entra a las 15:00 del mismo día.
 */
class StayAvailability
{
    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} entrada y salida con su hora */
    public function range(Business $business, string $checkin, string $checkout): array
    {
        $tz = $business->timezone;

        return [
            CarbonImmutable::parse($checkin.' '.$business->setting('checkin_time', '15:00'), $tz),
            CarbonImmutable::parse($checkout.' '.$business->setting('checkout_time', '12:00'), $tz),
        ];
    }

    public function nights(string $checkin, string $checkout): int
    {
        return (int) CarbonImmutable::parse($checkin)->diffInDays(CarbonImmutable::parse($checkout), false);
    }

    /** Devuelve el motivo si las fechas no sirven, o null. */
    public function validateDates(Business $business, ?string $checkin, ?string $checkout, bool $enforceRules = true): ?string
    {
        if (! $checkin || ! $checkout) {
            return 'Elija la fecha de entrada y la de salida.';
        }

        $today = now($business->timezone)->toDateString();
        $nights = $this->nights($checkin, $checkout);

        if ($enforceRules && $checkin < $today) {
            return 'La fecha de entrada ya pasó.';
        }

        if ($nights < 1) {
            return 'La salida debe ser al menos un día después de la entrada.';
        }

        $max = (int) $business->setting('max_nights', 14);
        if ($enforceRules && $nights > $max) {
            return "Puede reservar hasta {$max} noches en línea. Para estadías más largas, escríbanos.";
        }

        if ($enforceRules && $checkin > now($business->timezone)->addYear()->toDateString()) {
            return 'Solo se puede reservar hasta un año antes.';
        }

        return null;
    }

    /**
     * Habitaciones libres de un tipo, de la más pequeña a la más grande.
     *
     * @return Collection<int, Staff>
     */
    public function freeRooms(Service $type, CarbonImmutable $start, CarbonImmutable $end, ?int $guests = null, ?int $ignoreAppointmentId = null): Collection
    {
        return $type->staff()
            ->withoutGlobalScopes()
            ->where('staff.business_id', $type->business_id)
            ->where('staff.is_active', true)
            ->when($guests, fn ($q) => $q->where(fn ($w) => $w->whereNull('staff.capacity')->orWhere('staff.capacity', '>=', $guests)))
            ->orderByRaw('coalesce(staff.capacity, 9999)')
            ->orderBy('staff.sort_order')
            ->get()
            ->filter(fn (Staff $room) => $this->isFree($room, $start, $end, $ignoreAppointmentId))
            ->values();
    }

    public function isFree(Staff $room, CarbonImmutable $start, CarbonImmutable $end, ?int $ignoreAppointmentId = null): bool
    {
        $busy = Appointment::withoutGlobalScopes()
            ->where('staff_id', $room->id)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->where('starts_at', '<', $end)
            ->where('blocked_until', '>', $start)
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->exists();

        $closed = TimeOff::withoutGlobalScopes()
            ->where('business_id', $room->business_id)
            ->where(fn ($q) => $q->where('staff_id', $room->id)->orWhereNull('staff_id'))
            ->where('starts_at', '<', $end)
            ->where('ends_at', '>', $start)
            ->exists();

        return ! $busy && ! $closed;
    }

    /**
     * Tipos de habitación con disponibilidad para esas fechas.
     *
     * @return Collection<int, array{service: Service, free: int, nights: int, total: float}>
     */
    public function options(Business $business, string $checkin, string $checkout, int $guests): Collection
    {
        [$start, $end] = $this->range($business, $checkin, $checkout);
        $nights = $this->nights($checkin, $checkout);

        return Service::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn (Service $s) => [
                'service' => $s,
                'free' => $this->freeRooms($s, $start, $end, $guests)->count(),
                'nights' => $nights,
                'total' => round((float) $s->price * $nights, 2),
            ])
            ->filter(fn ($o) => $o['free'] > 0)
            ->values();
    }
}
