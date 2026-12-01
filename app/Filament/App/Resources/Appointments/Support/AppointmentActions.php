<?php

namespace App\Filament\App\Resources\Appointments\Support;

use App\Actions\CancelAppointment;
use App\Actions\ConfirmAppointment;
use App\Actions\MarkAppointmentOutcome;
use App\Actions\RescheduleAppointment;
use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Staff;
use App\Support\Phone;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class AppointmentActions
{
    public static function group(): ActionGroup
    {
        return ActionGroup::make([
            static::confirm(),
            static::depositPaid(),
            static::reschedule(),
            static::complete(),
            static::noShow(),
            static::whatsapp(),
            static::cancel(),
        ])->label('Acciones')->icon(Heroicon::OutlinedEllipsisVertical);
    }

    /** @return array<int, Action> */
    public static function all(): array
    {
        return [static::confirm(), static::depositPaid(), static::complete(), static::noShow(), static::reschedule(), static::whatsapp(), static::cancel()];
    }

    protected static function canUpdate(Appointment $record): bool
    {
        return auth()->user()->can('update', $record);
    }

    public static function confirm(): Action
    {
        return Action::make('confirm')
            ->label('Confirmar cita')
            ->icon(Heroicon::OutlinedCheckCircle)
            ->color('success')
            ->visible(fn (Appointment $record) => $record->status === AppointmentStatus::Pending && static::canUpdate($record))
            ->requiresConfirmation(fn (Appointment $record) => $record->depositPending())
            ->modalHeading('El anticipo todavía no está marcado como recibido')
            ->modalDescription('¿Confirmar de todos modos? Revise primero que el pago haya llegado.')
            ->action(function (Appointment $record) {
                app(ConfirmAppointment::class)->handle($record, 'panel');
                Notification::make()->success()->title('Cita confirmada')->body('Le avisamos al cliente por WhatsApp (si lo autorizó).')->send();
            });
    }

    /** El negocio revisó su cuenta o su enlace de pago y el anticipo sí llegó. */
    public static function depositPaid(): Action
    {
        return Action::make('depositPaid')
            ->label('Anticipo recibido')
            ->icon(Heroicon::OutlinedBanknotes)
            ->color('success')
            ->visible(fn (Appointment $record) => $record->depositPending() && static::canUpdate($record))
            ->requiresConfirmation()
            ->modalDescription(fn (Appointment $record) => 'Confirme que recibió $'.number_format((float) $record->deposit_amount, 2)
                .($record->deposit_reference ? ' (comprobante '.$record->deposit_reference.')' : '').'.')
            ->action(function (Appointment $record) {
                $record->forceFill(['deposit_status' => 'pagado', 'deposit_paid_at' => now()])->save();
                Notification::make()->success()->title('Anticipo marcado como recibido')->body($record->status === AppointmentStatus::Pending ? 'Ahora puede confirmar la reserva.' : null)->send();
            });
    }

    public static function complete(): Action
    {
        return Action::make('complete')
            ->label('Marcar como atendida')
            ->icon(Heroicon::OutlinedCheckBadge)
            ->color('success')
            ->visible(fn (Appointment $record) => in_array($record->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::NoShow], true)
                && $record->starts_at->isPast() && static::canUpdate($record))
            ->action(function (Appointment $record) {
                app(MarkAppointmentOutcome::class)->handle($record, AppointmentStatus::Completed);
                Notification::make()->success()->title('Cita marcada como atendida')->send();
            });
    }

    public static function noShow(): Action
    {
        return Action::make('noShow')
            ->label('No asistió')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->requiresConfirmation()
            ->modalDescription('Se sumará una inasistencia al historial del cliente.')
            ->visible(fn (Appointment $record) => in_array($record->status, [AppointmentStatus::Pending, AppointmentStatus::Confirmed, AppointmentStatus::Completed], true)
                && $record->starts_at->isPast() && static::canUpdate($record))
            ->action(function (Appointment $record) {
                app(MarkAppointmentOutcome::class)->handle($record, AppointmentStatus::NoShow);
                Notification::make()->warning()->title('Inasistencia registrada')->send();
            });
    }

    public static function cancel(): Action
    {
        return Action::make('cancel')
            ->label(fn (Appointment $record) => $record->status === AppointmentStatus::Pending ? 'Rechazar solicitud' : 'Cancelar cita')
            ->icon(Heroicon::OutlinedXCircle)
            ->color('gray')
            ->requiresConfirmation()
            ->modalHeading(fn (Appointment $record) => $record->status === AppointmentStatus::Pending ? '¿Rechazar esta solicitud?' : '¿Cancelar esta cita?')
            ->modalDescription('El horario quedará libre para otra persona.')
            ->schema([TextInput::make('reason')->label('Motivo (opcional)')->maxLength(200)])
            ->visible(fn (Appointment $record) => $record->status->isActive() && static::canUpdate($record))
            ->action(function (Appointment $record, array $data) {
                app(CancelAppointment::class)->handle($record, 'panel', $data['reason'] ?? null);
                Notification::make()->success()->title('Cita cancelada')->send();
            });
    }

    public static function whatsapp(): Action
    {
        return Action::make('whatsapp')
            ->label('Escribir por WhatsApp')
            ->icon(Heroicon::OutlinedChatBubbleLeftRight)
            ->color('success')
            ->url(fn (Appointment $record) => 'https://wa.me/'.Phone::forWhatsapp($record->customer->phone), shouldOpenInNewTab: true);
    }

    public static function reschedule(): Action
    {
        return Action::make('reschedule')
            ->label('Reprogramar')
            ->icon(Heroicon::OutlinedArrowPath)
            ->color('warning')
            ->visible(fn (Appointment $record) => $record->status->isActive() && static::canUpdate($record))
            ->modalHeading('Reprogramar cita')
            ->modalSubmitActionLabel('Guardar nuevo horario')
            ->fillForm(fn (Appointment $record) => [
                'staff_id' => $record->staff_id,
                'date' => $record->localStart()->toDateString(),
            ])
            ->schema(fn (Appointment $record) => [
                Select::make('staff_id')
                    ->label('Profesional')
                    ->options(fn () => $record->service->staff()->where('staff.is_active', true)->pluck('staff.name', 'staff.id'))
                    ->disabled(fn () => auth()->user()->isProfessional())
                    ->dehydrated()
                    ->required()
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('slot', null))
                    ->native(false),
                DatePicker::make('date')
                    ->label('Fecha')
                    ->required()
                    ->native(false)
                    ->minDate(today(Filament::getTenant()->timezone))
                    ->displayFormat('D d/m/Y')
                    ->live()
                    ->afterStateUpdated(fn (Set $set) => $set('slot', null)),
                Select::make('slot')
                    ->label('Hora disponible')
                    ->options(fn (Get $get) => SlotOptions::for($record->service_id, (int) $get('staff_id'), $get('date'), $record->id))
                    ->placeholder(fn (Get $get) => $get('date') ? 'Elija una hora' : 'Primero elija la fecha')
                    ->noOptionsMessage('No hay horarios libres ese día')
                    ->required()
                    ->native(false),
            ])
            ->action(function (Appointment $record, array $data, Action $action) {
                [$time, $staffId] = explode('|', $data['slot']);
                $tz = Filament::getTenant()->timezone;
                $start = CarbonImmutable::parse("{$data['date']} {$time}", $tz);

                try {
                    app(RescheduleAppointment::class)->handle($record, $start, Staff::findOrFail($staffId));
                } catch (SlotUnavailableException|BusinessReadOnlyException $e) {
                    Notification::make()->danger()->title('No se pudo reprogramar')->body($e->getMessage())->send();
                    $action->halt();
                }

                Notification::make()->success()->title('Cita reprogramada')
                    ->body('Quedó como pendiente de confirmar para el nuevo horario.')->send();
            });
    }
}
