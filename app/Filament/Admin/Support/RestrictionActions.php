<?php

namespace App\Filament\Admin\Support;

use App\Models\User;
use App\Services\AuditLogger;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;

/** Restringir (temporal), banear (permanente), quitar sanción y eliminar: para empleados y clientes. */
class RestrictionActions
{
    public static function durations(): array
    {
        return ['1' => '1 día', '3' => '3 días', '7' => '7 días', '15' => '15 días', '30' => '30 días', '90' => '3 meses', 'custom' => 'Hasta una fecha…'];
    }

    protected static function isSelf(Model $r): bool
    {
        return $r instanceof User && $r->getKey() === auth()->id();
    }

    protected static function untilFrom(array $data)
    {
        return $data['duration'] === 'custom'
            ? CarbonImmutable::parse($data['until'], 'America/El_Salvador')
            : now()->addDays((int) $data['duration']);
    }

    protected static function form(): array
    {
        return [
            Select::make('duration')->label('¿Por cuánto tiempo?')->options(static::durations())->default('7')->required()->live()->native(false),
            DateTimePicker::make('until')->label('Restringido hasta')->native(false)->minDate(now())
                ->visible(fn (Get $get) => $get('duration') === 'custom')->required(fn (Get $get) => $get('duration') === 'custom'),
            TextInput::make('reason')->label('Motivo (la persona lo verá al intentar entrar)')->maxLength(300)->placeholder('Reservas sin presentarse'),
        ];
    }

    public static function restrict(): Action
    {
        return Action::make('restrict')
            ->label('Restringir')
            ->icon(Heroicon::OutlinedClock)
            ->color('warning')
            ->visible(fn (Model $record) => ! $record->isBanned() && ! static::isSelf($record))
            ->modalHeading('Restringir por un tiempo')
            ->modalDescription('No podrá entrar ni reservar hasta la fecha. Sus sesiones abiertas se cierran.')
            ->schema(static::form())
            ->action(function (Model $record, array $data) {
                $record->restrictUntil(static::untilFrom($data), $data['reason'] ?? null);
                app(AuditLogger::class)->log('usuario.restringido', $record, ['hasta' => $record->suspended_until?->toIso8601String(), 'motivo' => $data['reason'] ?? null]);
                Notification::make()->success()->title('Cuenta restringida')->body($record->restrictionLabel())->send();
            });
    }

    public static function ban(): Action
    {
        return Action::make('ban')
            ->label('Banear')
            ->icon(Heroicon::OutlinedNoSymbol)
            ->color('danger')
            ->visible(fn (Model $record) => ! $record->isBanned() && ! static::isSelf($record))
            ->requiresConfirmation()
            ->modalHeading('Banear para siempre')
            ->modalDescription('No podrá volver a entrar. Su DUI, teléfono y correo quedan bloqueados para que no se registre de nuevo. Se puede deshacer con «Quitar sanción».')
            ->schema([TextInput::make('reason')->label('Motivo')->required()->maxLength(300)])
            ->action(function (Model $record, array $data) {
                $record->ban($data['reason']);
                app(AuditLogger::class)->log('usuario.baneado', $record, ['motivo' => $data['reason']]);
                Notification::make()->success()->title('Cuenta baneada')->send();
            });
    }

    public static function lift(): Action
    {
        return Action::make('lift')
            ->label('Quitar sanción')
            ->icon(Heroicon::OutlinedLockOpen)
            ->color('success')
            ->visible(fn (Model $record) => $record->isRestricted())
            ->requiresConfirmation()
            ->modalDescription(fn (Model $record) => 'Estado actual: '.$record->restrictionLabel().'. Podrá volver a entrar de inmediato.')
            ->action(function (Model $record) {
                $record->liftRestrictions();
                app(AuditLogger::class)->log('usuario.sancion_quitada', $record);
                Notification::make()->success()->title('Sanción quitada')->send();
            });
    }

    public static function delete(): DeleteAction
    {
        return DeleteAction::make()
            ->label('Eliminar')
            ->hidden(fn (Model $record) => static::isSelf($record) || ($record instanceof User && $record->isSuperAdmin()))
            ->modalDescription('Se borra la cuenta. El historial de reservas de los negocios se conserva. Si quiere impedir que se registre de nuevo, mejor use «Banear».')
            ->after(fn (Model $record) => app(AuditLogger::class)->log('usuario.eliminado', null, ['cuenta' => class_basename($record).' #'.$record->getKey(), 'nombre' => $record->name]));
    }

    /** @return array<int, Action> */
    public static function row(): array
    {
        return [static::restrict(), static::ban(), static::lift(), static::delete()];
    }

    /** @return array<int, BulkAction> */
    public static function bulk(): array
    {
        $safe = fn (Collection $records) => $records->reject(fn (Model $r) => static::isSelf($r) || ($r instanceof User && $r->isSuperAdmin()));

        return [
            BulkAction::make('restrictMany')->label('Restringir seleccionados')->icon(Heroicon::OutlinedClock)->color('warning')
                ->schema(static::form())
                ->action(function (Collection $records, array $data) use ($safe) {
                    $safe($records)->each(fn (Model $r) => $r->restrictUntil(static::untilFrom($data), $data['reason'] ?? null));
                    Notification::make()->success()->title('Cuentas restringidas')->send();
                })->deselectRecordsAfterCompletion(),
            BulkAction::make('banMany')->label('Banear seleccionados')->icon(Heroicon::OutlinedNoSymbol)->color('danger')
                ->requiresConfirmation()->schema([TextInput::make('reason')->label('Motivo')->required()->maxLength(300)])
                ->action(function (Collection $records, array $data) use ($safe) {
                    $safe($records)->each(fn (Model $r) => $r->ban($data['reason']));
                    Notification::make()->success()->title('Cuentas baneadas')->send();
                })->deselectRecordsAfterCompletion(),
            BulkAction::make('liftMany')->label('Quitar sanción a seleccionados')->icon(Heroicon::OutlinedLockOpen)->color('success')
                ->requiresConfirmation()
                ->action(fn (Collection $records) => $records->each->liftRestrictions())->deselectRecordsAfterCompletion(),
            DeleteBulkAction::make()->label('Eliminar seleccionados')
                ->using(fn (Collection $records) => $safe($records)->each->delete()),
        ];
    }

    public static function statusColumn(): TextColumn
    {
        return TextColumn::make('access_status')->label('Acceso')->badge()
            ->state(fn (Model $r) => $r->restrictionLabel())
            ->color(fn (Model $r) => $r->isBanned() ? 'danger' : ($r->isSuspended() ? 'warning' : 'success'))
            ->tooltip(fn (Model $r) => $r->restriction_reason);
    }

    public static function statusFilter(): SelectFilter
    {
        return SelectFilter::make('access')->label('Acceso')
            ->options(['activo' => 'Activos', 'restringido' => 'Restringidos (temporal)', 'baneado' => 'Baneados'])
            ->query(fn (Builder $query, array $data) => match ($data['value'] ?? null) {
                'activo' => $query->whereNull('banned_at')->where('is_active', true)->where(fn ($q) => $q->whereNull('suspended_until')->orWhere('suspended_until', '<=', now())),
                'restringido' => $query->whereNull('banned_at')->where('suspended_until', '>', now()),
                'baneado' => $query->where(fn ($q) => $q->whereNotNull('banned_at')->orWhere('is_active', false)),
                default => $query,
            });
    }
}
