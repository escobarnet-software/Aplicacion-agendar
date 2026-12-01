<?php

namespace App\Filament\App\Resources\Appointments\Pages;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Filament\App\Actions\ExportExcelAction;
use App\Filament\App\Actions\ImportSpreadsheetAction;
use App\Filament\App\Resources\Appointments\AppointmentResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListAppointments extends ListRecords
{
    protected static string $resource = AppointmentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ExportExcelAction::make('export', 'citas', fn ($e, $d) => $e->appointments($d['from'] ?? null, $d['to'] ?? null, isset($d['staff_id']) ? (int) $d['staff_id'] : null), withStaff: true),
            ImportSpreadsheetAction::make('appointments')->visible(fn () => auth()->user()->managesAllAppointments()),
            CreateAction::make()->label('Nueva cita'),
        ];
    }

    /** Si hay solicitudes esperando, se abre esa pestaña primero. */
    public function getDefaultActiveTab(): string|int|null
    {
        return AppointmentResource::getEloquentQuery()->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->exists()
            ? 'por_confirmar'
            : 'proximas';
    }

    public function getTabs(): array
    {
        $tz = 'America/El_Salvador';
        $todayStart = now($tz)->startOfDay();

        return [
            'por_confirmar' => Tab::make('Por confirmar')
                ->icon('heroicon-m-inbox-arrow-down')
                ->badge(fn () => AppointmentResource::getEloquentQuery()->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->count() ?: null)
                ->badgeColor('warning')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('status', AppointmentStatus::Pending)->where('starts_at', '>=', now())->reorder('starts_at')),
            'en_linea' => Tab::make('Reservas en línea')
                ->icon('heroicon-m-globe-alt')
                ->badge(fn () => AppointmentResource::getEloquentQuery()->where('source', AppointmentSource::PublicPage)->where('created_at', '>=', now()->subDay())->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->where('source', AppointmentSource::PublicPage)->reorder('created_at', 'desc')),
            'proximas' => Tab::make('Próximas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('starts_at', '>=', now()->subHour())
                    ->whereIn('status', [AppointmentStatus::Pending, AppointmentStatus::Confirmed])),
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereBetween('starts_at', [$todayStart, $todayStart->copy()->endOfDay()])),
            'por_cerrar' => Tab::make('Por marcar asistencia')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('starts_at', '<', now())
                    ->whereIn('status', [AppointmentStatus::Pending, AppointmentStatus::Confirmed])
                    ->reorder('starts_at', 'desc')),
            'todas' => Tab::make('Todas')
                ->modifyQueryUsing(fn (Builder $query) => $query->reorder('starts_at', 'desc')),
        ];
    }
}
