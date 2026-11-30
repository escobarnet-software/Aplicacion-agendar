<?php

namespace App\Filament\App\Widgets;

use App\Enums\AppointmentStatus;
use App\Filament\App\Resources\Appointments\AppointmentResource;
use App\Models\Appointment;
use Filament\Facades\Filament;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

/** Las citas de hoy; el profesional ve solo las suyas. */
class TodayAppointments extends TableWidget
{
    protected static ?int $sort = 6;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $tz = Filament::getTenant()->timezone;
        $day = now($tz)->toImmutable();

        return $table
            ->heading('Citas de hoy')
            ->query(fn () => AppointmentResource::getEloquentQuery()
                ->whereBetween('starts_at', [$day->startOfDay(), $day->endOfDay()])
                ->where('status', '!=', AppointmentStatus::Cancelled))
            ->defaultSort('starts_at')
            ->paginated(false)
            ->recordUrl(fn (Appointment $r) => AppointmentResource::getUrl('view', ['record' => $r]))
            ->columns([
                TextColumn::make('starts_at')->label('Hora')->dateTime('g:i A'),
                TextColumn::make('customer.name')->label('Cliente'),
                TextColumn::make('service.name')->label('Servicio')->toggleable(),
                TextColumn::make('staff.name')->label('Profesional')->toggleable(),
                TextColumn::make('status')->label('Estado')->badge(),
            ])
            ->emptyStateIcon('heroicon-o-sun')
            ->emptyStateHeading('No hay citas para hoy')
            ->emptyStateDescription('Comparta su enlace de reservas para llenar la agenda.');
    }
}
