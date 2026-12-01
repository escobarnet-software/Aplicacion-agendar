<?php

namespace App\Filament\App\Resources\Appointments\Support;

use App\Models\Service;
use App\Models\Staff;
use App\Services\AvailabilityService;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Filament\Facades\Filament;

/** Opciones de hora disponibles para los formularios del panel. */
class SlotOptions
{
    /**
     * @return array<string, string> "HH:MM|staff_id" => "9:30 a. m. · Dra. Ana"
     */
    public static function for(?int $serviceId, ?int $staffId, ?string $date, ?int $ignoreAppointmentId = null, ?int $partySize = null): array
    {
        if (! $serviceId || ! $date) {
            return [];
        }

        $business = Filament::getTenant();
        $service = Service::find($serviceId);
        $staff = $staffId ? Staff::find($staffId) : null;

        if (! $service) {
            return [];
        }

        $availability = app(AvailabilityService::class);

        // Al reprogramar, la cita actual no debe bloquear su propio horario.
        if ($ignoreAppointmentId && $staff) {
            return static::forIgnoring($availability, $business, $service, $staff, $date, $ignoreAppointmentId);
        }

        $names = Staff::pluck('name', 'id');
        $now = now();
        $options = [];

        foreach ($availability->slotsForDay($business, $service, $staff, $date, enforceBookingRules: false, partySize: $partySize) as $slot) {
            if ($slot['start']->lessThan($now->copy()->subMinutes(30))) {
                continue;
            }

            $label = static::label($slot['start']);

            if (! $staff) {
                $label .= ' · '.$names[$slot['staff_id']];
            }

            $options[$slot['time'].'|'.$slot['staff_id']] = $label;
        }

        return $options;
    }

    protected static function forIgnoring(AvailabilityService $availability, $business, Service $service, Staff $staff, string $date, int $ignoreId): array
    {
        $tz = $business->timezone;
        $day = CarbonImmutable::parse($date, $tz)->startOfDay();
        $step = (int) $business->setting('slot_interval', 15);
        $options = [];

        for ($t = $day; $t->lessThan($day->addDay()); $t = $t->addMinutes($step)) {
            if ($t->isPast()) {
                continue;
            }

            if ($availability->isAvailable($staff, $service, $t, $ignoreId)) {
                $options[$t->format('H:i').'|'.$staff->id] = static::label($t);
            }
        }

        return $options;
    }

    public static function label(CarbonInterface $time): string
    {
        return $time->format('g:i').' '.($time->hour < 12 ? 'a. m.' : 'p. m.');
    }
}
