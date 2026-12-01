<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum AppointmentStatus: string implements HasColor, HasLabel
{
    case Pending = 'pendiente';
    case Confirmed = 'confirmada';
    case Cancelled = 'cancelada';
    case Completed = 'completada';
    case NoShow = 'no_asistio';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pending => 'Por confirmar',
            self::Confirmed => 'Confirmada',
            self::Cancelled => 'Cancelada',
            self::Completed => 'Completada',
            self::NoShow => 'No asistió',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Confirmed => 'info',
            self::Cancelled => 'gray',
            self::Completed => 'success',
            self::NoShow => 'danger',
        };
    }

    /** Cómo lo ve el cliente: deja claro que solo el negocio confirma. */
    public function clientLabel(): string
    {
        return match ($this) {
            self::Pending => 'Esperando confirmación',
            self::Confirmed => 'Confirmada por el negocio',
            default => $this->getLabel(),
        };
    }

    public function clientHint(): ?string
    {
        return match ($this) {
            self::Pending => 'Su solicitud llegó al negocio. Todavía no es una cita confirmada: le avisaremos por WhatsApp cuando la confirmen.',
            self::Confirmed => 'El negocio aceptó su cita. Le enviaremos un recordatorio antes de la hora.',
            self::Cancelled => 'Esta cita se canceló y el horario quedó libre.',
            default => null,
        };
    }

    /** Estados que ocupan el horario del profesional. */
    public static function blocking(): array
    {
        return [self::Pending, self::Confirmed, self::Completed, self::NoShow];
    }

    public static function blockingValues(): array
    {
        return array_map(fn (self $s) => $s->value, self::blocking());
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Pending, self::Confirmed], true);
    }
}
