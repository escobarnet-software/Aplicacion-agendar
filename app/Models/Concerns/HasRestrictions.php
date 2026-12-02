<?php

namespace App\Models\Concerns;

use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Control de acceso desde el administrador:
 *  - Restringir: no puede entrar hasta una fecha (temporal).
 *  - Banear: no puede entrar nunca más (permanente). Su DUI/teléfono/correo quedan ocupados,
 *    así no puede volver a registrarse con los mismos datos.
 */
trait HasRestrictions
{
    public function initializeHasRestrictions(): void
    {
        $this->mergeCasts(['suspended_until' => 'datetime', 'banned_at' => 'datetime']);
    }

    public function isBanned(): bool
    {
        return $this->banned_at !== null || ! ($this->is_active ?? true);
    }

    public function isSuspended(): bool
    {
        return $this->suspended_until !== null && $this->suspended_until->isFuture();
    }

    public function isRestricted(): bool
    {
        return $this->isBanned() || $this->isSuspended();
    }

    /** Texto para la persona y para el administrador. */
    public function restrictionMessage(): ?string
    {
        $reason = $this->restriction_reason ? ' Motivo: '.$this->restriction_reason.'.' : '';

        if ($this->isBanned()) {
            return 'Su cuenta fue bloqueada de forma permanente.'.$reason.' Si cree que es un error, escriba a soporte.';
        }

        if ($this->isSuspended()) {
            return 'Su cuenta está restringida hasta el '
                .$this->suspended_until->setTimezone('America/El_Salvador')->locale('es')->translatedFormat('j \d\e F \d\e Y, g:i A').'.'.$reason;
        }

        return null;
    }

    public function restrictionLabel(): string
    {
        return match (true) {
            $this->isBanned() => 'Baneado',
            $this->isSuspended() => 'Restringido hasta '.$this->suspended_until->setTimezone('America/El_Salvador')->format('d/m/Y g:i A'),
            default => 'Activo',
        };
    }

    public function restrictUntil(CarbonInterface $until, ?string $reason = null): void
    {
        $this->forceFill(['suspended_until' => $until, 'restriction_reason' => $reason])->save();
        $this->endSessions();
    }

    public function ban(?string $reason = null): void
    {
        $this->forceFill(['banned_at' => now(), 'suspended_until' => null, 'restriction_reason' => $reason])->save();
        $this->endSessions();
    }

    public function liftRestrictions(): void
    {
        $this->forceFill(['banned_at' => null, 'suspended_until' => null, 'restriction_reason' => null, 'is_active' => true])->save();
    }

    /** Cierra sus sesiones abiertas y anula el «recordarme». */
    public function endSessions(): void
    {
        $this->forceFill(['remember_token' => Str::random(60)])->saveQuietly();

        if (config('session.driver') === 'database' && $this instanceof User) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $this->getKey())->delete();
        }
    }

    public function scopeRestricted($query)
    {
        return $query->where(fn ($q) => $q->whereNotNull('banned_at')->orWhere('is_active', false)->orWhere('suspended_until', '>', now()));
    }
}
