<?php

namespace App\Filament\App\Resources\Appointments;

use App\Enums\AppointmentStatus;
use App\Filament\App\Resources\Appointments\Pages\CreateAppointment;
use App\Filament\App\Resources\Appointments\Pages\ListAppointments;
use App\Filament\App\Resources\Appointments\Pages\ViewAppointment;
use App\Filament\App\Resources\Appointments\Support\AppointmentActions;
use App\Models\Appointment;
use App\Support\Phone;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Colors\Color;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

class AppointmentResource extends Resource
{
    protected static ?string $model = Appointment::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQueueList;

    protected static string|UnitEnum|null $navigationGroup = 'Agenda';

    protected static ?string $modelLabel = 'cita';

    protected static ?string $pluralModelLabel = 'citas';

    protected static ?string $slug = 'citas';

    protected static ?string $navigationLabel = 'Lista de citas';

    protected static ?int $navigationSort = 20;

    /** El profesional solo ve sus propias citas. */
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery()->with(['customer', 'service', 'staff']);
        $user = auth()->user();

        if ($user?->isProfessional()) {
            $query->whereHas('staff', fn (Builder $q) => $q->where('user_id', $user->id));
        }

        return $query;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = static::getEloquentQuery()
            ->where('status', AppointmentStatus::Pending)
            ->where('starts_at', '>=', now())
            ->count();

        return $count ? (string) $count : null;
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Solicitudes de clientes esperando que usted las confirme';
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema->components([
            Section::make('Cita')->columns(['default' => 2, 'md' => 3])->schema([
                TextEntry::make('starts_at')->label('Fecha y hora')->dateTime('l d \d\e F, g:i A'),
                TextEntry::make('service.name')->label('Servicio'),
                TextEntry::make('staff.name')->label('Profesional'),
                TextEntry::make('status')->label('Estado')->badge(),
                TextEntry::make('price')->label('Precio')->money('USD'),
                TextEntry::make('source')->label('Origen')->badge()->color('gray'),
                TextEntry::make('confirmed_via')->label('Confirmada por')->placeholder('Aún no: use «Confirmar cita»')
                    ->formatStateUsing(fn (?string $state) => match ($state) {
                        'whatsapp', 'enlace' => 'El cliente (versión anterior)',
                        'panel' => 'El negocio, desde el panel',
                        default => $state,
                    }),
                TextEntry::make('attendance_ack_at')->label('¿El cliente dijo que viene?')
                    ->state(fn (Appointment $r) => $r->attendance_ack_at ? 'Sí, respondió «Sí asistiré» por WhatsApp' : null)
                    ->placeholder('Todavía no responde')
                    ->visible(fn (Appointment $r) => $r->status->isActive()),
                TextEntry::make('cancel_reason')->label('Motivo de cancelación')->placeholder('—')
                    ->visible(fn (Appointment $r) => $r->status === AppointmentStatus::Cancelled),
                TextEntry::make('notes')->label('Notas')->placeholder('Sin notas')->columnSpanFull(),
            ]),
            Section::make('Cliente')->columns(['default' => 2, 'md' => 3])->schema([
                TextEntry::make('customer.name')->label('Nombre'),
                TextEntry::make('customer.phone')->label('WhatsApp')
                    ->formatStateUsing(fn ($state) => Phone::display($state)),
                TextEntry::make('customer.no_show_count')->label('Inasistencias previas')->badge()
                    ->color(fn (int $state) => $state === 0 ? 'success' : 'danger'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')->label('Fecha')->dateTime('D d/m · g:i A')->sortable()->weight('medium'),
                TextColumn::make('customer.name')->label('Cliente')->searchable()
                    ->description(fn (Appointment $r) => Phone::display($r->customer->phone)),
                TextColumn::make('service.name')->label('Servicio')->toggleable(),
                TextColumn::make('staff.name')->label('Profesional')->toggleable()
                    ->icon(Heroicon::Square2Stack)->iconColor(fn (Appointment $r) => Color::hex($r->staff->color)),
                TextColumn::make('status')->label('Estado')->badge(),
                TextColumn::make('whatsapp')->label('WhatsApp')->toggleable()
                    ->state(fn (Appointment $r) => $r->messageLogs()->where('direction', 'out')->latest('id')->first()?->status)
                    ->badge()
                    ->placeholder('—'),
                TextColumn::make('created_at')->label('Reservada')->since()->sortable()->toggleable(),
                TextColumn::make('price')->label('Precio')->money('USD')->alignEnd()->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(AppointmentStatus::class)->multiple(),
                SelectFilter::make('staff_id')->label('Profesional')->relationship('staff', 'name')
                    ->visible(fn () => ! auth()->user()->isProfessional()),
                Filter::make('date')->label('Fecha')
                    ->schema([
                        DatePicker::make('from')->label('Desde')->native(false),
                        DatePicker::make('until')->label('Hasta')->native(false),
                    ])
                    ->query(fn (Builder $query, array $data) => $query
                        ->when($data['from'] ?? null, fn ($q, $d) => $q->where('starts_at', '>=', CarbonImmutable::parse($d, 'America/El_Salvador')->startOfDay()))
                        ->when($data['until'] ?? null, fn ($q, $d) => $q->where('starts_at', '<=', CarbonImmutable::parse($d, 'America/El_Salvador')->endOfDay()))),
            ])
            ->recordActions([AppointmentActions::group()])
            ->recordUrl(fn (Appointment $r) => static::getUrl('view', ['record' => $r]))
            ->emptyStateIcon(Heroicon::OutlinedCalendar)
            ->emptyStateHeading('No hay citas en esta vista')
            ->emptyStateDescription('Cree una cita o comparta su enlace de reservas para que sus clientes reserven solos.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListAppointments::route('/'),
            'create' => CreateAppointment::route('/nueva'),
            'view' => ViewAppointment::route('/{record}'),
        ];
    }
}
