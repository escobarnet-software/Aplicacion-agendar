<?php

namespace App\Filament\App\Widgets;

use App\Actions\RescheduleAppointment;
use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Filament\App\Resources\Appointments\AppointmentResource;
use App\Filament\App\Resources\Appointments\Pages\CreateAppointment;
use App\Models\Appointment;
use App\Models\Staff;
use Carbon\CarbonImmutable;
use Carbon\WeekDay;
use Filament\Facades\Filament;
use Filament\Notifications\Notification;
use Guava\Calendar\Enums\CalendarViewType;
use Guava\Calendar\Filament\CalendarWidget;
use Guava\Calendar\ValueObjects\CalendarEvent;
use Guava\Calendar\ValueObjects\CalendarResource;
use Guava\Calendar\ValueObjects\DateClickInfo;
use Guava\Calendar\ValueObjects\EventClickInfo;
use Guava\Calendar\ValueObjects\EventDropInfo;
use Guava\Calendar\ValueObjects\FetchInfo;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

/**
 * Agenda del negocio: una columna por profesional (vista día),
 * semana y lista. Arrastrar una cita la reprograma con validación de choques.
 */
class AgendaCalendar extends CalendarWidget
{
    protected static bool $isDiscovered = false;

    protected CalendarViewType $calendarView = CalendarViewType::ResourceTimeGridDay;

    protected WeekDay $firstDay = WeekDay::Monday;

    protected bool $useFilamentTimezone = true;

    protected bool $eventClickEnabled = true;

    protected bool $eventDragEnabled = true;

    protected bool $dateClickEnabled = true;

    protected bool $dayMaxEvents = true;

    protected string|HtmlString|bool|null $heading = null;

    public ?int $staffFilter = null;

    public function getOptions(): array
    {
        return [
            'headerToolbar' => [
                'start' => 'prev,next today',
                'center' => 'title',
                'end' => 'resourceTimeGridDay,timeGridWeek,listWeek',
            ],
            'buttonText' => [
                'today' => 'Hoy',
                'resourceTimeGridDay' => 'Día',
                'timeGridWeek' => 'Semana',
                'listWeek' => 'Lista',
            ],
            'slotMinTime' => '06:00:00',
            'slotMaxTime' => '21:00:00',
            'slotDuration' => '00:15:00',
            'slotLabelInterval' => '01:00',
            'scrollTime' => now(Filament::getTenant()->timezone)->subHour()->format('H:00:00'),
            // Abre en el día local del negocio (de noche, en UTC ya sería «mañana»).
            'date' => now(Filament::getTenant()->timezone)->toDateString(),
            'nowIndicator' => true,
            'allDaySlot' => false,
            'height' => 'auto',
            'noEventsContent' => 'No hay citas en estas fechas',
        ];
    }

    protected function visibleStaff(): Builder
    {
        $user = auth()->user();

        return Staff::query()
            ->where('is_active', true)
            ->when($user->isProfessional(), fn ($q) => $q->where('user_id', $user->id))
            ->when($this->staffFilter, fn ($q) => $q->whereKey($this->staffFilter))
            ->orderBy('sort_order');
    }

    protected function getResources(): Collection|array|Builder
    {
        return $this->visibleStaff()->get()->map(fn (Staff $s) => CalendarResource::make($s->id)
            ->title($s->name)
            ->eventBackgroundColor($s->color));
    }

    protected function getEvents(FetchInfo $info): Collection|array|Builder
    {
        $staffIds = $this->visibleStaff()->pluck('id');

        return Appointment::query()
            ->with(['customer', 'service', 'staff', 'extraTables'])
            ->whereIn('staff_id', $staffIds)
            ->where('status', '!=', AppointmentStatus::Cancelled)
            ->where('starts_at', '<', $info->end)
            ->where('ends_at', '>', $info->start)
            ->get()
            ->map(fn (Appointment $a) => $this->toEvent($a));
    }

    protected function toEvent(Appointment $a): CalendarEvent
    {
        $icon = match ($a->status) {
            AppointmentStatus::Pending => 'POR CONFIRMAR · ',
            AppointmentStatus::Confirmed => '✓ ',
            AppointmentStatus::Completed => '● ',
            AppointmentStatus::NoShow => '✕ ',
            default => '',
        };

        $muted = in_array($a->status, [AppointmentStatus::Completed, AppointmentStatus::NoShow], true);

        return CalendarEvent::make($a)
            ->title($icon.$a->customer->name.' · '.$a->service->name)
            ->start($a->starts_at)
            ->end($a->ends_at)
            ->resourceIds(array_merge([$a->staff_id], $a->extraTables->pluck('id')->all()))
            ->backgroundColor($muted ? '#94A3B8' : $a->staff->color)
            ->textColor('#ffffff')
            ->editable($a->status->isActive() && $a->starts_at->isFuture())
            ->styles([
                'opacity: 0.8; background-image: repeating-linear-gradient(135deg, rgba(255,255,255,.18) 0 6px, transparent 6px 12px)' => $a->status === AppointmentStatus::Pending,
                'border-left: 3px solid rgba(0,0,0,.25)' => true,
            ])
            ->extendedProp('estado', $a->status->getLabel());
    }

    protected function onEventClick(EventClickInfo $info, Model $event, ?string $action = null): void
    {
        $this->redirect(AppointmentResource::getUrl('view', ['record' => $event]));
    }

    protected function onDateClick(DateClickInfo $info): void
    {
        $local = CarbonImmutable::instance($info->date)->setTimezone(Filament::getTenant()->timezone);

        $params = ['fecha' => $local->toDateString()];

        if (! $info->allDay && $local->format('H:i') !== '00:00') {
            $params['hora'] = $local->format('H:i');
        }

        if ($info->resource) {
            $params['profesional'] = $info->resource->getId();
        }

        $this->redirect(CreateAppointment::getUrl($params));
    }

    protected function onEventDrop(EventDropInfo $info, Model $event): bool
    {
        /** @var Appointment $event */
        if (! auth()->user()->can('update', $event)) {
            return false;
        }

        $start = CarbonImmutable::instance($info->event->getStart());
        $resourceIds = $info->event->getResourceIds();
        $staff = $resourceIds ? Staff::find((int) $resourceIds[0]) : $event->staff;

        try {
            app(RescheduleAppointment::class)->handle($event, $start, $staff);
        } catch (SlotUnavailableException|BusinessReadOnlyException $e) {
            Notification::make()->danger()->title('No se pudo mover la cita')->body($e->getMessage())->send();

            return false;
        }

        Notification::make()->success()
            ->title('Cita movida')
            ->body('Nuevo horario: '.$start->setTimezone(Filament::getTenant()->timezone)->translatedFormat('l j, g:i A'))
            ->send();

        return true;
    }
}
