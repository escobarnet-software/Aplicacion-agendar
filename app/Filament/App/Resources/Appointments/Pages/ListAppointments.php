<?php

namespace App\Filament\App\Resources\Appointments\Pages;

use App\Enums\AppointmentStatus;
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
        return [CreateAction::make()->label('Nueva cita')];
    }

    public function getTabs(): array
    {
        $tz = 'America/El_Salvador';
        $todayStart = now($tz)->startOfDay();

        return [
            'proximas' => Tab::make('Próximas')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('starts_at', '>=', now()->subHour())
                    ->whereIn('status', [AppointmentStatus::Pending, AppointmentStatus::Confirmed])),
            'hoy' => Tab::make('Hoy')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereBetween('starts_at', [$todayStart, $todayStart->copy()->endOfDay()])),
            'sin_confirmar' => Tab::make('Sin confirmar')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('starts_at', '>=', now())->where('status', AppointmentStatus::Pending)),
            'por_cerrar' => Tab::make('Por marcar asistencia')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('starts_at', '<', now())
                    ->whereIn('status', [AppointmentStatus::Pending, AppointmentStatus::Confirmed])
                    ->reorder('starts_at', 'desc')),
            'todas' => Tab::make('Todas')
                ->modifyQueryUsing(fn (Builder $query) => $query->reorder('starts_at', 'desc')),
        ];
    }
}
