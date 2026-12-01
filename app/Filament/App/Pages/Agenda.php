<?php

namespace App\Filament\App\Pages;

use App\Enums\BookingMode;
use App\Filament\App\Actions\ExportExcelAction;
use App\Filament\App\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\App\Widgets\AgendaCalendar;
use App\Models\Appointment;
use App\Models\Staff;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

class Agenda extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendar;

    protected static string|UnitEnum|null $navigationGroup = 'Agenda';

    protected static ?string $navigationLabel = 'Agenda';

    protected static ?string $title = 'Agenda';

    protected static ?string $slug = 'agenda';

    protected static ?int $navigationSort = 10;

    public static function shouldRegisterNavigation(): bool
    {
        return Filament::getTenant()?->mode() !== BookingMode::Orders;
    }

    protected string $view = 'filament.app.pages.agenda';

    public ?int $staffFilter = null;

    public function getStaffOptions(): array
    {
        if (auth()->user()->isProfessional()) {
            return [];
        }

        return Staff::where('is_active', true)->orderBy('sort_order')->get(['id', 'name', 'color'])->all();
    }

    public function getCalendarWidget(): string
    {
        return AgendaCalendar::class;
    }

    protected function getHeaderActions(): array
    {
        return [
            ExportExcelAction::make('export', 'agenda', fn ($e, $d) => $e->appointments($d['from'] ?? null, $d['to'] ?? null, isset($d['staff_id']) ? (int) $d['staff_id'] : null), withStaff: true),
            Action::make('new')
                ->label('Nueva cita')
                ->icon(Heroicon::Plus)
                ->url(CreateAppointment::getUrl())
                ->visible(fn () => auth()->user()->can('create', Appointment::class)),
        ];
    }
}
