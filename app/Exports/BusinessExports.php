<?php

namespace App\Exports;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use App\Models\TimeOff;
use App\Services\DemandReport;
use App\Support\Excel\ExcelReport;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Reportes de Excel de cada sección del panel del negocio. */
class BusinessExports
{
    public function __construct(protected Business $business) {}

    public static function for(Business $business): static
    {
        return new static($business);
    }

    protected function tz(): string
    {
        return $this->business->timezone;
    }

    protected function range(?string $from, ?string $to): array
    {
        return [
            $from ? CarbonImmutable::parse($from, $this->tz())->startOfDay() : null,
            $to ? CarbonImmutable::parse($to, $this->tz())->endOfDay() : null,
        ];
    }

    protected function rangeLabel(?string $from, ?string $to): ?string
    {
        if (! $from && ! $to) {
            return null;
        }

        $f = fn ($d) => CarbonImmutable::parse($d)->format('d/m/Y');

        return ($from ? 'del '.$f($from) : 'desde el inicio').' '.($to ? 'al '.$f($to) : 'a la fecha');
    }

    public function appointments(?string $from = null, ?string $to = null, ?int $staffId = null, ?Builder $base = null): ExcelReport
    {
        [$start, $end] = $this->range($from, $to);

        $rows = ($base ?? Appointment::query())
            ->with(['customer', 'service', 'staff'])
            ->where('appointments.business_id', $this->business->id)
            ->when($start, fn ($q) => $q->where('starts_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('starts_at', '<=', $end))
            ->when($staffId, fn ($q) => $q->where('staff_id', $staffId))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (Appointment $a) => [
                'date' => $a->starts_at,
                'time' => $a->starts_at,
                'weekday' => ucfirst($a->localStart()->translatedFormat('l')),
                'customer' => $a->customer?->name,
                'phone' => Phone::display($a->customer?->phone),
                'service' => $a->service?->name,
                'staff' => $a->staff?->name,
                'status' => $a->status->getLabel(),
                'source' => $a->source?->getLabel(),
                'confirmed_via' => match ($a->confirmed_via) {
                    'whatsapp' => 'WhatsApp', 'enlace' => 'Enlace', 'panel' => 'Panel', default => '',
                },
                'price' => $a->status === AppointmentStatus::Cancelled ? 0 : $a->price,
                'notes' => $a->notes,
            ]);

        return ExcelReport::make('Reporte de citas', $this->business->name, $this->tz())
            ->subtitle($this->rangeLabel($from, $to))
            ->columns([
                'date' => ['Fecha', 'date'],
                'time' => ['Hora', 'time'],
                'weekday' => ['Día', 'text', 12],
                'customer' => ['Cliente', 'text', 28],
                'phone' => ['WhatsApp', 'text', 12],
                'service' => ['Servicio', 'text', 26],
                'staff' => ['Profesional', 'text', 26],
                'status' => ['Estado', 'text', 14],
                'source' => ['Origen', 'text', 18],
                'confirmed_via' => ['Confirmó por', 'text', 13],
                'price' => ['Precio', 'money'],
                'notes' => ['Notas', 'text', 30],
            ])
            ->rows($rows)
            ->addSheet('Resumen por mes', [
                'month' => ['Mes', 'text', 18],
                'total' => ['Citas', 'int'],
                'completed' => ['Atendidas', 'int'],
                'no_show' => ['No asistió', 'int'],
                'cancelled' => ['Canceladas', 'int'],
                'no_show_rate' => ['% inasistencia', 'percent', 15],
                'revenue' => ['Ingresos', 'money', 14],
            ], $this->monthlySummary($rows))
            ->sheetPerMonth('date');
    }

    protected function monthlySummary(Collection $rows): Collection
    {
        return $rows->groupBy(fn ($r) => $r['date']->copy()->setTimezone($this->tz())->format('Y-m'))
            ->sortKeys()
            ->map(function (Collection $g, string $ym) {
                [$y, $m] = explode('-', $ym);
                $completed = $g->where('status', AppointmentStatus::Completed->getLabel())->count();
                $noShow = $g->where('status', AppointmentStatus::NoShow->getLabel())->count();

                return [
                    'month' => ExcelReport::MONTHS[(int) $m].' '.$y,
                    'total' => $g->count(),
                    'completed' => $completed,
                    'no_show' => $noShow,
                    'cancelled' => $g->where('status', AppointmentStatus::Cancelled->getLabel())->count(),
                    'no_show_rate' => ($completed + $noShow) > 0 ? $noShow / ($completed + $noShow) : 0,
                    'revenue' => $g->whereIn('status', [AppointmentStatus::Completed->getLabel()])->sum('price'),
                ];
            })->values();
    }

    /**
     * Reporte personalizado por rango: citas (general, resumen y hoja por mes) más las
     * secciones elegidas: clientes nuevos y demanda por día, hora y mapa de calor.
     *
     * @param  array<int, string>  $sections  clientes | demanda
     */
    public function custom(string $from, string $to, array $sections = ['clientes', 'demanda']): ExcelReport
    {
        $report = $this->appointments($from, $to);
        [$start, $end] = $this->range($from, $to);

        if (in_array('clientes', $sections, true)) {
            $new = Customer::query()->where('business_id', $this->business->id)->whereBetween('created_at', [$start, $end])
                ->withCount('appointments')->orderBy('created_at')->get()
                ->map(fn (Customer $c) => ['name' => $c->name, 'phone' => Phone::display($c->phone), 'email' => $c->email, 'appointments' => $c->appointments_count, 'created' => CarbonImmutable::instance($c->created_at)]);
            $report->addSheet('Clientes nuevos', [
                'name' => ['Cliente', 'text', 30], 'phone' => ['WhatsApp', 'text', 12], 'email' => ['Correo', 'text', 28],
                'appointments' => ['Citas', 'int'], 'created' => ['Registrado', 'date', 14],
            ], $new);
        }

        if (in_array('demanda', $sections, true)) {
            $demand = DemandReport::for($this->business, $start, $end);
            $report->addSheet('Demanda por día', [
                'day' => ['Día', 'text', 14], 'requested' => ['Citas solicitadas', 'int', 18], 'searched' => ['Veces buscado en línea', 'int', 22], 'conversion' => ['% que terminó en reserva', 'percent', 22],
            ], $demand->byWeekday());
            $report->addSheet('Demanda por hora', ['hour' => ['Hora', 'text', 14], 'requested' => ['Citas solicitadas', 'int', 18]], $demand->byHour());

            $heat = $demand->heatmap();
            $cols = ['day' => ['Día', 'text', 14]];
            foreach ($heat['hours'] as $i => $label) {
                $cols['h'.$i] = [$label, 'int', 11];
            }
            $report->addSheet('Mapa de calor', $cols, collect($heat['rows'])->map(fn ($r) => ['day' => $r['day']] + collect($r['cells'])->mapWithKeys(fn ($v, $i) => ['h'.$i => $v])->all()));
            $report->addSheet('Días más buscados', ['date' => ['Fecha', 'date'], 'searches' => ['Búsquedas', 'int']], $demand->topSearchedDates(31));
        }

        return $report;
    }

    public function customers(?string $from = null, ?string $to = null): ExcelReport
    {
        [$start, $end] = $this->range($from, $to);

        $rows = Customer::query()
            ->where('business_id', $this->business->id)
            ->when($start, fn ($q) => $q->where('created_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('created_at', '<=', $end))
            ->withCount(['appointments', 'appointments as completed_count' => fn ($q) => $q->where('status', AppointmentStatus::Completed)])
            ->withSum(['appointments as spent' => fn ($q) => $q->where('status', AppointmentStatus::Completed)], 'price')
            ->withMax('appointments as last_visit', 'starts_at')
            ->orderBy('name')
            ->get()
            ->map(fn (Customer $c) => [
                'name' => $c->name,
                'phone' => Phone::display($c->phone),
                'email' => $c->email,
                'consent' => $c->hasWhatsappConsent() ? 'Sí' : 'No',
                'appointments' => $c->appointments_count,
                'completed' => $c->completed_count,
                'no_shows' => $c->no_show_count,
                'spent' => (float) $c->spent,
                'last_visit' => $c->last_visit ? CarbonImmutable::parse($c->last_visit, 'UTC') : null,
                'created' => $c->created_at ? CarbonImmutable::instance($c->created_at) : null,
                'notes' => $c->notes,
            ]);

        return ExcelReport::make('Reporte de clientes', $this->business->name, $this->tz())
            ->subtitle($this->rangeLabel($from, $to))
            ->columns([
                'name' => ['Cliente', 'text', 30],
                'phone' => ['WhatsApp', 'text', 12],
                'email' => ['Correo', 'text', 28],
                'consent' => ['Acepta WhatsApp', 'text', 15],
                'appointments' => ['Citas', 'int'],
                'completed' => ['Atendidas', 'int'],
                'no_shows' => ['Inasistencias', 'int', 14],
                'spent' => ['Total gastado', 'money', 14],
                'last_visit' => ['Última cita', 'date'],
                'created' => ['Cliente desde', 'date', 14],
                'notes' => ['Notas', 'text', 30],
            ])
            ->rows($rows)
            ->sheetPerMonth('created');
    }

    /** Catálogo y, por mes, el rendimiento de cada servicio o profesional (últimos 12 meses). */
    public function catalog(string $type): ExcelReport
    {
        $isStaff = $type === 'staff';
        $items = $isStaff
            ? Staff::where('business_id', $this->business->id)->with('services')->orderBy('sort_order')->get()
            : Service::where('business_id', $this->business->id)->withCount('staff')->orderBy('sort_order')->get();

        $report = ExcelReport::make($isStaff ? 'Reporte de profesionales' : 'Reporte de servicios', $this->business->name, $this->tz());

        $report->columns($isStaff ? [
            'name' => ['Profesional', 'text', 28],
            'specialty' => ['Especialidad', 'text', 24],
            'services' => ['Servicios que atiende', 'text', 44],
            'active' => ['Activo', 'text', 10],
        ] : [
            'name' => ['Servicio', 'text', 30],
            'duration' => ['Duración (min)', 'int', 15],
            'buffer' => ['Preparación (min)', 'int', 17],
            'price' => ['Precio', 'money'],
            'staff' => ['Profesionales', 'int', 14],
            'active' => ['Activo', 'text', 10],
        ])->rows($items->map(fn ($i) => $isStaff ? [
            'name' => $i->name, 'specialty' => $i->specialty, 'services' => $i->services->pluck('name')->implode(', '), 'active' => $i->is_active ? 'Sí' : 'No',
        ] : [
            'name' => $i->name, 'duration' => $i->duration_minutes, 'buffer' => $i->buffer_minutes, 'price' => $i->price, 'staff' => $i->staff_count, 'active' => $i->is_active ? 'Sí' : 'No',
        ]));

        $key = $isStaff ? 'staff_id' : 'service_id';
        $now = CarbonImmutable::now($this->tz());

        for ($i = 11; $i >= 0; $i--) {
            $m = $now->subMonthsNoOverflow($i);
            $stats = Appointment::query()
                ->where('business_id', $this->business->id)
                ->whereBetween('starts_at', [$m->startOfMonth(), $m->endOfMonth()])
                ->selectRaw("{$key} as item_id, count(*) as total,
                    sum(case when status = 'completada' then 1 else 0 end) as completed,
                    sum(case when status = 'no_asistio' then 1 else 0 end) as no_show,
                    sum(case when status = 'cancelada' then 1 else 0 end) as cancelled,
                    sum(case when status = 'completada' then price else 0 end) as revenue")
                ->groupBy($key)
                ->get()
                ->keyBy('item_id');

            if ($stats->isEmpty()) {
                continue;
            }

            $report->addSheet(ExcelReport::MONTHS[$m->month].' '.$m->year, [
                'name' => [$isStaff ? 'Profesional' : 'Servicio', 'text', 30],
                'total' => ['Citas', 'int'],
                'completed' => ['Atendidas', 'int'],
                'no_show' => ['No asistió', 'int'],
                'cancelled' => ['Canceladas', 'int'],
                'revenue' => ['Ingresos', 'money', 14],
            ], $items->map(fn ($item) => [
                'name' => $item->name,
                'total' => (int) ($stats[$item->id]->total ?? 0),
                'completed' => (int) ($stats[$item->id]->completed ?? 0),
                'no_show' => (int) ($stats[$item->id]->no_show ?? 0),
                'cancelled' => (int) ($stats[$item->id]->cancelled ?? 0),
                'revenue' => (float) ($stats[$item->id]->revenue ?? 0),
            ])->sortByDesc('total')->values());
        }

        return $report;
    }

    public function timeOff(?string $from = null, ?string $to = null): ExcelReport
    {
        [$start, $end] = $this->range($from, $to);

        $rows = TimeOff::query()
            ->with('staff')
            ->where('business_id', $this->business->id)
            ->when($start, fn ($q) => $q->where('ends_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('starts_at', '<=', $end))
            ->orderBy('starts_at')
            ->get()
            ->map(fn (TimeOff $t) => [
                'who' => $t->staff?->name ?? 'Todo el negocio',
                'starts' => $t->starts_at,
                'ends' => $t->ends_at,
                'days' => max(1, (int) ceil($t->starts_at->diffInHours($t->ends_at) / 24)),
                'reason' => $t->reason?->getLabel(),
                'note' => $t->note,
            ]);

        return ExcelReport::make('Feriados y ausencias', $this->business->name, $this->tz())
            ->subtitle($this->rangeLabel($from, $to))
            ->columns([
                'who' => ['Aplica a', 'text', 28],
                'starts' => ['Desde', 'datetime'],
                'ends' => ['Hasta', 'datetime'],
                'days' => ['Días', 'int', 8],
                'reason' => ['Motivo', 'text', 16],
                'note' => ['Nota', 'text', 34],
            ])
            ->rows($rows)
            ->sheetPerMonth('starts');
    }
}
