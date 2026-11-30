<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Models\Appointment;
use App\Models\Business;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Métricas del negocio con datos reales.
 *
 * Citas recuperadas (la métrica clave para renovar):
 *   Se compara la tasa de inasistencia de las citas que recibieron recordatorio
 *   por WhatsApp contra las que no lo recibieron (historial del propio negocio,
 *   últimos 180 días). Las recuperadas del mes son las inasistencias que se
 *   habrían esperado sin recordatorio menos las que realmente ocurrieron.
 *   Mientras no haya historial suficiente sin recordatorio (menos de 20 citas),
 *   se cuentan las cancelaciones hechas por WhatsApp con anticipación, que liberan
 *   el horario para otra persona en vez de convertirse en una silla vacía.
 */
class ReportService
{
    public const MIN_BASELINE_SAMPLE = 20;

    public function __construct(protected Business $business) {}

    public static function for(Business $business): static
    {
        return new static($business);
    }

    /** @return array{0: CarbonImmutable, 1: CarbonImmutable} */
    public function monthRange(?CarbonImmutable $month = null): array
    {
        $month ??= CarbonImmutable::now($this->business->timezone);

        return [$month->startOfMonth(), $month->endOfMonth()];
    }

    protected function query(): Builder
    {
        return Appointment::withoutGlobalScopes()->where('appointments.business_id', $this->business->id);
    }

    /** Subconsulta: la cita recibió el recordatorio de 24 h. */
    protected function withReminder(Builder $q, bool $with = true): Builder
    {
        $method = $with ? 'whereExists' : 'whereNotExists';

        return $q->{$method}(fn ($sub) => $sub->select(DB::raw(1))
            ->from('message_logs')
            ->whereColumn('message_logs.appointment_id', 'appointments.id')
            ->where('message_logs.template', MessageTemplate::Reminder24h->value)
            ->whereIn('message_logs.status', MessageStatus::billableValues()));
    }

    protected function finished(Builder $q): Builder
    {
        return $q->whereIn('status', [AppointmentStatus::Completed->value, AppointmentStatus::NoShow->value]);
    }

    /** @return array{rate: ?float, sample: int} */
    public function noShowRate(bool $withReminder, ?CarbonImmutable $from = null, ?CarbonImmutable $to = null): array
    {
        $from ??= CarbonImmutable::now()->subDays(180);
        $to ??= CarbonImmutable::now();

        $base = $this->withReminder($this->finished($this->query()), $withReminder)->whereBetween('starts_at', [$from, $to]);

        $total = (clone $base)->count();
        $noShows = (clone $base)->where('status', AppointmentStatus::NoShow->value)->count();

        return ['rate' => $total > 0 ? $noShows / $total : null, 'sample' => $total];
    }

    public function monthSummary(?CarbonImmutable $month = null): array
    {
        [$start, $end] = $this->monthRange($month);
        $inMonth = fn () => $this->query()->whereBetween('starts_at', [$start, $end]);

        $total = $inMonth()->where('status', '!=', AppointmentStatus::Cancelled->value)->count();
        $finished = $this->finished($inMonth())->where('starts_at', '<=', now())->count();
        $noShows = $inMonth()->where('status', AppointmentStatus::NoShow->value)->count();
        $confirmedByWhatsapp = $inMonth()->where('confirmed_via', 'whatsapp')->count();
        $revenue = (float) $inMonth()->whereIn('status', [
            AppointmentStatus::Completed->value, AppointmentStatus::Confirmed->value, AppointmentStatus::Pending->value,
        ])->sum('price');

        return [
            'total' => $total,
            'finished' => $finished,
            'no_shows' => $noShows,
            'no_show_rate' => $finished > 0 ? $noShows / $finished : null,
            'confirmed_by_whatsapp' => $confirmedByWhatsapp,
            'revenue' => $revenue,
        ];
    }

    /**
     * @return array{count: int, value: float, method: string, rate_with: ?float, rate_without: ?float}
     */
    public function recovered(?CarbonImmutable $month = null): array
    {
        [$start, $end] = $this->monthRange($month);
        $end = $end->min(CarbonImmutable::now());

        $without = $this->noShowRate(false);
        $with = $this->noShowRate(true);

        $avgPrice = (float) ($this->query()->where('status', AppointmentStatus::Completed->value)->avg('price') ?? 0);

        if ($without['sample'] >= self::MIN_BASELINE_SAMPLE && $without['rate'] !== null) {
            $reminded = $this->withReminder($this->finished($this->query()))->whereBetween('starts_at', [$start, $end]);
            $remindedTotal = (clone $reminded)->count();
            $remindedNoShows = (clone $reminded)->where('status', AppointmentStatus::NoShow->value)->count();

            $count = max(0, (int) round($remindedTotal * $without['rate']) - $remindedNoShows);

            return [
                'count' => $count,
                'value' => round($count * $avgPrice, 2),
                'method' => 'comparacion',
                'rate_with' => $with['rate'],
                'rate_without' => $without['rate'],
            ];
        }

        // Sin historial suficiente: cancelaciones por WhatsApp con 12 h o más de anticipación.
        $freed = $this->query()
            ->where('status', AppointmentStatus::Cancelled->value)
            ->where('cancelled_via', 'whatsapp')
            ->whereBetween('starts_at', [$start, $this->monthRange($month)[1]])
            ->whereRaw("starts_at - cancelled_at >= interval '12 hours'")
            ->get(['price']);

        return [
            'count' => $freed->count(),
            'value' => round((float) $freed->sum('price'), 2),
            'method' => 'cancelaciones',
            'rate_with' => $with['rate'],
            'rate_without' => $without['rate'],
        ];
    }

    /** Ingresos estimados del mes por servicio o por profesional. */
    public function revenueBy(string $dimension, ?CarbonImmutable $month = null): Collection
    {
        [$start, $end] = $this->monthRange($month);
        [$table, $key] = $dimension === 'staff' ? ['staff', 'staff_id'] : ['services', 'service_id'];

        return $this->query()
            ->join($table, "{$table}.id", '=', "appointments.{$key}")
            ->whereBetween('appointments.starts_at', [$start, $end])
            ->whereIn('appointments.status', [AppointmentStatus::Completed->value, AppointmentStatus::Confirmed->value, AppointmentStatus::Pending->value])
            ->groupBy("{$table}.id", "{$table}.name")
            ->orderByDesc('total')
            ->get([DB::raw("{$table}.name as name"), DB::raw('sum(appointments.price) as total'), DB::raw('count(*) as appointments')])
            ->map(fn ($r) => ['name' => $r->name, 'total' => (float) $r->total, 'appointments' => (int) $r->appointments]);
    }

    /** Tasa de inasistencia de los últimos meses. @return array<string, ?float> */
    public function noShowTrend(int $months = 6): array
    {
        $now = CarbonImmutable::now($this->business->timezone);
        $out = [];

        for ($i = $months - 1; $i >= 0; $i--) {
            $m = $now->subMonthsNoOverflow($i);
            $s = $this->monthSummary($m);
            $out[$m->translatedFormat('M Y')] = $s['no_show_rate'];
        }

        return $out;
    }
}
