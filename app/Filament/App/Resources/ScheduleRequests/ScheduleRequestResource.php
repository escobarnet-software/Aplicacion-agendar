<?php

namespace App\Filament\App\Resources\ScheduleRequests;

use App\Filament\App\Resources\ScheduleRequests\Pages\ListScheduleRequests;
use App\Models\ScheduleRequest;
use App\Services\ScheduleService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/** Propuestas de horario de los profesionales, para que el dueño las apruebe. */
class ScheduleRequestResource extends Resource
{
    protected static ?string $model = ScheduleRequest::class;

    protected static ?string $tenantRelationshipName = 'scheduleRequests';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Mi negocio';

    protected static ?string $modelLabel = 'solicitud de horario';

    protected static ?string $pluralModelLabel = 'solicitudes de horario';

    protected static ?string $slug = 'solicitudes-horario';

    protected static ?string $navigationLabel = 'Solicitudes de horario';

    protected static ?int $navigationSort = 25;

    public static function canViewAny(): bool
    {
        return auth()->user()?->isOwner() ?? false;
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $n = ScheduleRequest::where('status', ScheduleRequest::PENDING)->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['staff', 'reviewer']))
            ->columns([
                TextColumn::make('staff.name')->label('Profesional')->weight('medium'),
                TextColumn::make('blocks')->label('Horario propuesto')->state(fn (ScheduleRequest $r) => $r->summary())->wrap(),
                TextColumn::make('message')->label('Mensaje')->placeholder('—')->wrap()->toggleable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (string $state) => ucfirst($state))
                    ->color(fn (string $state) => match ($state) {
                        'aprobado' => 'success', 'rechazado' => 'danger', default => 'warning'
                    }),
                TextColumn::make('created_at')->label('Enviada')->since(),
            ])
            ->filters([
                SelectFilter::make('status')->label('Estado')->options(['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'])->default('pendiente'),
            ])
            ->recordActions([
                Action::make('approve')->label('Aprobar')->icon(Heroicon::OutlinedCheck)->color('success')
                    ->visible(fn (ScheduleRequest $r) => $r->status === ScheduleRequest::PENDING)
                    ->requiresConfirmation()
                    ->modalDescription('El profesional pasará a horario personalizado con este horario. Las citas ya agendadas no se mueven.')
                    ->action(function (ScheduleRequest $r) {
                        app(ScheduleService::class)->approve($r, auth()->user());
                        Notification::make()->success()->title('Horario aprobado')->send();
                    }),
                Action::make('reject')->label('Rechazar')->icon(Heroicon::OutlinedXMark)->color('danger')
                    ->visible(fn (ScheduleRequest $r) => $r->status === ScheduleRequest::PENDING)
                    ->schema([TextInput::make('reason')->label('Motivo (lo verá el profesional)')->maxLength(200)])
                    ->action(function (ScheduleRequest $r, array $data) {
                        app(ScheduleService::class)->reject($r, auth()->user(), $data['reason'] ?? null);
                        Notification::make()->success()->title('Propuesta rechazada')->send();
                    }),
            ])
            ->emptyStateHeading('No hay solicitudes de horario')
            ->emptyStateDescription('Cuando un profesional proponga un horario desde «Mi horario», aparecerá aquí.');
    }

    public static function getPages(): array
    {
        return ['index' => ListScheduleRequests::route('/')];
    }
}
