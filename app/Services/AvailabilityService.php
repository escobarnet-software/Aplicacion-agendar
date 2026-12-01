<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Service;
use App\Models\Staff;
use App\Models\TimeOff;
use App\Models\WorkingHour;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

/**
 * Calcula los horarios realmente disponibles.
 *
 * Disponible = horario laboral del profesional
 *            − ausencias del profesional y cierres del negocio
 *            − citas no canceladas (incluido su tiempo de preparación)
 *            − anticipación mínima y horizonte máximo (solo en la página pública).
 *
 * Internamente trabaja con marcas de tiempo Unix para que la aritmética
 * de intervalos sea exacta y no dependa de zonas horarias.
 */
class AvailabilityService
{
    /** @var array<string, array{free: array<int, array{0:int,1:int}>, busy: array<int, array{0:int,1:int}>}> */
    protected array $cache = [];

    /**
     * Profesionales activos que ofrecen el servicio.
     *
     * @return Collection<int, Staff>
     */
    public function candidateStaff(Service $service, ?Staff $staff = null, ?int $partySize = null): Collection
    {
        if ($staff) {
            $fits = $partySize === null || $staff->capacity === null || $staff->capacity >= $partySize;

            return ($staff->is_active ?? true) && $fits && $service->staff()->where('staff.id', $staff->id)->exists()
                ? collect([$staff])
                : collect();
        }

        return $service->staff()
            ->withoutGlobalScopes()
            ->where('staff.business_id', $service->business_id)
            ->where('staff.is_active', true)
            // Mesas / habitaciones: solo donde caben todos, de la más pequeña a la más grande.
            ->when($partySize, fn ($q) => $q->where(fn ($w) => $w->whereNull('staff.capacity')->orWhere('staff.capacity', '>=', $partySize))
                ->orderByRaw('coalesce(staff.capacity, 9999)'))
            ->orderBy('staff.sort_order')
            ->orderBy('staff.id')
            ->get();
    }

    /**
     * Horarios disponibles de un día.
     *
     * @return array<int, array{time: string, start: CarbonImmutable, staff_id: int}>
     */
    public function slotsForDay(
        Business $business,
        Service $service,
        ?Staff $staff,
        CarbonInterface|string $date,
        bool $enforceBookingRules = true,
        ?int $partySize = null,
    ): array {
        $tz = $business->timezone;
        $day = CarbonImmutable::parse(is_string($date) ? $date : $date->format('Y-m-d'), $tz)->startOfDay();

        if ($enforceBookingRules && ! $this->dayWithinHorizon($business, $day)) {
            return [];
        }

        $step = max(5, (int) $business->setting('slot_interval', 15)) * 60;
        $earliest = $enforceBookingRules
            ? now()->addMinutes((int) $business->setting('min_notice_minutes', 120))->getTimestamp()
            : PHP_INT_MIN;

        $byTime = [];

        foreach ($this->candidateStaff($service, $staff, $partySize) as $candidate) {
            $duration = $service->durationFor($candidate) * 60;
            $block = $duration + $service->buffer_minutes * 60;
            $ctx = $this->dayContext($business, $candidate, $day);

            foreach ($ctx['free'] as [$ws, $we]) {
                for ($t = $ws; $t + $duration <= $we; $t += $step) {
                    if ($t < $earliest) {
                        continue;
                    }

                    if ($this->overlapsAny($t, $t + $block, $ctx['busy'])) {
                        continue;
                    }

                    $byTime[$t][] = $candidate;
                }
            }
        }

        ksort($byTime);

        $loads = $staff ? [] : $this->dailyLoads($business, $day);
        $slots = [];

        foreach ($byTime as $ts => $candidates) {
            // "Cualquiera": se asigna al profesional con menos citas ese día.
            // Con personas (mesas): la mesa más pequeña donde caben, para no gastar mesas grandes.
            usort($candidates, fn (Staff $a, Staff $b) => $partySize
                ? [($a->capacity ?? 9999), ($loads[$a->id] ?? 0), $a->id] <=> [($b->capacity ?? 9999), ($loads[$b->id] ?? 0), $b->id]
                : [($loads[$a->id] ?? 0), $a->sort_order, $a->id] <=> [($loads[$b->id] ?? 0), $b->sort_order, $b->id]);

            $start = CarbonImmutable::createFromTimestamp($ts, $tz);

            $slots[] = [
                'time' => $start->format('H:i'),
                'start' => $start,
                'staff_id' => $candidates[0]->id,
            ];
        }

        return $slots;
    }

    /**
     * Días con al menos un horario disponible (para el calendario de la página pública).
     *
     * @return array<string, int> fecha => cantidad de horarios
     */
    public function availableDays(Business $business, Service $service, ?Staff $staff, CarbonInterface $from, int $days, ?int $partySize = null): array
    {
        $result = [];
        $day = CarbonImmutable::parse($from->format('Y-m-d'), $business->timezone);

        for ($i = 0; $i < $days; $i++) {
            $date = $day->addDays($i);
            $count = count($this->slotsForDay($business, $service, $staff, $date, true, $partySize));

            if ($count > 0) {
                $result[$date->format('Y-m-d')] = $count;
            }
        }

        return $result;
    }

    /**
     * ¿Cabe una cita en este horario exacto? Se usa al guardar (panel y página pública).
     */
    public function isAvailable(
        Staff $staff,
        Service $service,
        CarbonInterface $start,
        ?int $ignoreAppointmentId = null,
        bool $enforceBookingRules = false,
    ): bool {
        $business = $staff->business()->withoutGlobalScopes()->first();
        $tz = $business->timezone;
        $localStart = CarbonImmutable::instance($start)->setTimezone($tz);
        $day = $localStart->startOfDay();

        if ($enforceBookingRules) {
            $earliest = now()->addMinutes((int) $business->setting('min_notice_minutes', 120));

            if ($localStart->lessThan($earliest) || ! $this->dayWithinHorizon($business, $day)) {
                return false;
            }
        }

        if (! $service->staff()->where('staff.id', $staff->id)->exists()) {
            return false;
        }

        $duration = $service->durationFor($staff) * 60;
        $block = $duration + $service->buffer_minutes * 60;
        $s = $localStart->getTimestamp();

        $this->forget($staff, $day);
        $ctx = $this->dayContext($business, $staff, $day, $ignoreAppointmentId);

        $fitsInWindow = collect($ctx['free'])->contains(fn ($w) => $s >= $w[0] && $s + $duration <= $w[1]);

        return $fitsInWindow && ! $this->overlapsAny($s, $s + $block, $ctx['busy']);
    }

    /**
     * Para citas que el negocio pone fuera del horario normal: solo revisa que no choque
     * con otra cita ni con una ausencia. Devuelve el motivo si no se puede, o null.
     */
    public function conflictOutsideHours(Staff $staff, Service $service, CarbonInterface $start, ?int $ignoreAppointmentId = null): ?string
    {
        $business = $staff->business()->withoutGlobalScopes()->first();
        $localStart = CarbonImmutable::instance($start)->setTimezone($business->timezone);
        $day = $localStart->startOfDay();
        $s = $localStart->getTimestamp();
        $e = $s + ($service->durationFor($staff) + $service->buffer_minutes) * 60;

        if (! $service->staff()->where('staff.id', $staff->id)->exists()) {
            return "{$staff->name} no tiene asignado el servicio «{$service->name}». Asígnelo en Servicios o elija otro profesional.";
        }

        $this->forget($staff, $day);
        $ctx = $this->dayContext($business, $staff, $day, $ignoreAppointmentId);

        if ($this->overlapsAny($s, $e, $ctx['busy'])) {
            return "{$staff->name} ya tiene otra cita que choca con esa hora. Elija otra hora.";
        }

        $off = TimeOff::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where(fn ($q) => $q->where('staff_id', $staff->id)->orWhereNull('staff_id'))
            ->where('starts_at', '<', CarbonImmutable::createFromTimestamp($e))
            ->where('ends_at', '>', CarbonImmutable::createFromTimestamp($s))
            ->first();

        if ($off) {
            return 'A esa hora hay una ausencia registrada ('.($off->reason?->getLabel() ?? 'feriado o permiso').'). Quítela en «Feriados y ausencias» si de verdad va a atender.';
        }

        return null;
    }

    /**
     * Ventanas libres y bloques ocupados de un profesional en un día.
     *
     * @return array{free: array<int, array{0:int,1:int}>, busy: array<int, array{0:int,1:int}>}
     */
    public function dayContext(Business $business, Staff $staff, CarbonImmutable $day, ?int $ignoreAppointmentId = null): array
    {
        $key = $staff->id.'|'.$day->format('Y-m-d').'|'.($ignoreAppointmentId ?? 0);

        if (isset($this->cache[$key])) {
            return $this->cache[$key];
        }

        $dayStart = $day->startOfDay();
        $dayEnd = $dayStart->addDay();

        $windows = WorkingHour::withoutGlobalScopes()
            ->where('staff_id', $staff->id)
            ->where('day_of_week', $dayStart->dayOfWeek)
            ->orderBy('starts_at')
            ->get()
            ->map(fn (WorkingHour $h) => [
                $dayStart->setTimeFromTimeString($h->starts_at)->getTimestamp(),
                $dayStart->setTimeFromTimeString($h->ends_at)->getTimestamp(),
            ])
            ->filter(fn ($w) => $w[1] > $w[0])
            ->values()
            ->all();

        $offs = TimeOff::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where(fn ($q) => $q->where('staff_id', $staff->id)->orWhereNull('staff_id'))
            ->where('starts_at', '<', $dayEnd)
            ->where('ends_at', '>', $dayStart)
            ->get()
            ->map(fn (TimeOff $o) => [$o->starts_at->getTimestamp(), $o->ends_at->getTimestamp()])
            ->all();

        $busy = Appointment::withoutGlobalScopes()
            ->where('staff_id', $staff->id)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->where('starts_at', '<', $dayEnd->addHours(12))
            ->where('blocked_until', '>', $dayStart->subHours(12))
            ->when($ignoreAppointmentId, fn ($q) => $q->whereKeyNot($ignoreAppointmentId))
            ->get(['starts_at', 'blocked_until'])
            ->map(fn (Appointment $a) => [$a->starts_at->getTimestamp(), $a->blocked_until->getTimestamp()])
            ->all();

        return $this->cache[$key] = [
            'free' => static::subtract($windows, $offs),
            'busy' => $busy,
        ];
    }

    /**
     * Resta intervalos: ventanas − cortes.
     *
     * @param  array<int, array{0:int,1:int}>  $windows
     * @param  array<int, array{0:int,1:int}>  $cuts
     * @return array<int, array{0:int,1:int}>
     */
    public static function subtract(array $windows, array $cuts): array
    {
        foreach ($cuts as [$cs, $ce]) {
            $next = [];

            foreach ($windows as [$ws, $we]) {
                if ($ce <= $ws || $cs >= $we) {
                    $next[] = [$ws, $we];

                    continue;
                }

                if ($cs > $ws) {
                    $next[] = [$ws, $cs];
                }

                if ($ce < $we) {
                    $next[] = [$ce, $we];
                }
            }

            $windows = $next;
        }

        return array_values($windows);
    }

    /** @param  array<int, array{0:int,1:int}>  $intervals */
    protected function overlapsAny(int $start, int $end, array $intervals): bool
    {
        foreach ($intervals as [$s, $e]) {
            if ($start < $e && $end > $s) {
                return true;
            }
        }

        return false;
    }

    protected function dayWithinHorizon(Business $business, CarbonImmutable $day): bool
    {
        $today = now($business->timezone)->toImmutable()->startOfDay();
        $max = $today->addDays((int) $business->setting('max_days_ahead', 60));

        return $day->greaterThanOrEqualTo($today) && $day->lessThanOrEqualTo($max);
    }

    /** @return array<int, int> staff_id => citas del día */
    protected function dailyLoads(Business $business, CarbonImmutable $day): array
    {
        return Appointment::withoutGlobalScopes()
            ->where('business_id', $business->id)
            ->where('status', '!=', AppointmentStatus::Cancelled->value)
            ->whereBetween('starts_at', [$day->startOfDay(), $day->endOfDay()])
            ->selectRaw('staff_id, count(*) as total')
            ->groupBy('staff_id')
            ->pluck('total', 'staff_id')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    public function forget(Staff $staff, CarbonImmutable $day): void
    {
        $prefix = $staff->id.'|'.$day->format('Y-m-d').'|';

        foreach (array_keys($this->cache) as $key) {
            if (str_starts_with($key, $prefix)) {
                unset($this->cache[$key]);
            }
        }
    }

    public function flush(): void
    {
        $this->cache = [];
    }
}
