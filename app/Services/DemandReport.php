<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\BookingSearch;
use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

/**
 * Demanda: qué días y horas se buscan y se solicitan más.
 * - Solicitadas: citas creadas (cualquier estado), por el día y la hora de la cita.
 * - Buscadas: días que los clientes miraron en la página de reservas.
 */
class DemandReport
{
    public const WEEKDAYS = [1 => 'Lunes', 'Martes', 'Miércoles', 'Jueves', 'Viernes', 'Sábado', 'Domingo'];

    protected Collection $appointments;

    public function __construct(protected Business $business, protected CarbonImmutable $from, protected CarbonImmutable $to) {}

    public static function for(Business $business, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): static
    {
        $tz = $business->timezone;

        return new static(
            $business,
            ($from ?? CarbonImmutable::now($tz)->subDays(89))->setTimezone($tz)->startOfDay(),
            ($to ?? CarbonImmutable::now($tz))->setTimezone($tz)->endOfDay(),
        );
    }

    /** Horas locales de inicio de las citas solicitadas en el rango. */
    protected function requested(): Collection
    {
        return $this->appointments ??= Appointment::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->whereBetween('starts_at', [$this->from, $this->to])
            ->get(['starts_at', 'status', 'source', 'price'])
            ->map(fn ($a) => $a->starts_at->setTimezone($this->business->timezone));
    }

    /** @return array<int, array{day: string, requested: int, searched: int, conversion: ?float}> */
    public function byWeekday(): array
    {
        $req = $this->requested()->countBy(fn ($d) => $d->dayOfWeekIso);

        $searched = BookingSearch::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->whereBetween('searched_date', [$this->from->toDateString(), $this->to->toDateString()])
            ->get(['searched_date'])
            ->countBy(fn ($s) => $s->searched_date->dayOfWeekIso);

        $online = Appointment::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->where('source', 'pagina_publica')
            ->whereBetween('starts_at', [$this->from, $this->to])
            ->get(['starts_at'])
            ->countBy(fn ($a) => $a->starts_at->setTimezone($this->business->timezone)->dayOfWeekIso);

        $out = [];
        foreach (self::WEEKDAYS as $n => $name) {
            $s = (int) ($searched[$n] ?? 0);
            $out[] = [
                'day' => $name,
                'requested' => (int) ($req[$n] ?? 0),
                'searched' => $s,
                'conversion' => $s > 0 ? min(1, ($online[$n] ?? 0) / $s) : null,
            ];
        }

        return $out;
    }

    /** @return array<int, array{hour: string, requested: int}> */
    public function byHour(): array
    {
        $req = $this->requested()->countBy(fn ($d) => $d->hour);
        $hours = $req->keys()->sort()->values();

        if ($hours->isEmpty()) {
            return [];
        }

        $out = [];
        for ($h = $hours->first(); $h <= $hours->last(); $h++) {
            $out[] = ['hour' => $this->hourLabel($h), 'requested' => (int) ($req[$h] ?? 0)];
        }

        return $out;
    }

    /** Mapa de calor día × hora. @return array{hours: array<int, string>, rows: array<int, array>} */
    public function heatmap(): array
    {
        $req = $this->requested();
        $hours = $req->map->hour->unique()->sort()->values();

        if ($hours->isEmpty()) {
            return ['hours' => [], 'rows' => [], 'max' => 0];
        }

        $range = range($hours->first(), $hours->last());
        $grid = $req->groupBy(fn ($d) => $d->dayOfWeekIso)->map(fn ($g) => $g->countBy(fn ($d) => $d->hour));
        $max = 0;
        $rows = [];

        foreach (self::WEEKDAYS as $n => $name) {
            $cells = array_map(fn ($h) => (int) ($grid[$n][$h] ?? 0), $range);
            $max = max($max, ...$cells);
            $rows[] = ['day' => $name, 'cells' => $cells];
        }

        return ['hours' => array_map(fn ($h) => $this->hourLabel($h), $range), 'rows' => $rows, 'max' => $max];
    }

    /** Los días de calendario más buscados. @return array<int, array{date: CarbonImmutable, searches: int}> */
    public function topSearchedDates(int $limit = 10): array
    {
        return BookingSearch::withoutGlobalScopes()
            ->where('business_id', $this->business->id)
            ->whereBetween('created_at', [$this->from, $this->to])
            ->selectRaw('searched_date, count(*) as total')
            ->groupBy('searched_date')
            ->orderByDesc('total')
            ->limit($limit)
            ->get()
            ->map(fn ($r) => ['date' => CarbonImmutable::parse($r->searched_date, $this->business->timezone), 'searches' => (int) $r->total])
            ->all();
    }

    public function summary(): array
    {
        $byDay = collect($this->byWeekday());
        $byHour = collect($this->byHour());

        return [
            'busiest_day' => $byDay->sortByDesc('requested')->first()['day'] ?? null,
            'quietest_day' => $byDay->filter(fn ($d) => $d['requested'] > 0)->sortBy('requested')->first()['day'] ?? null,
            'peak_hour' => $byHour->sortByDesc('requested')->first()['hour'] ?? null,
            'searches' => $byDay->sum('searched'),
            'requested' => $byDay->sum('requested'),
        ];
    }

    public function hourLabel(int $h): string
    {
        $h12 = $h % 12 === 0 ? 12 : $h % 12;

        return $h12.':00 '.($h < 12 ? 'a. m.' : 'p. m.');
    }

    public function from(): CarbonImmutable
    {
        return $this->from;
    }

    public function to(): CarbonImmutable
    {
        return $this->to;
    }
}
