<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum MessageStatus: string implements HasColor, HasLabel
{
    case Queued = 'en_cola';
    case Sent = 'enviado';
    case Delivered = 'entregado';
    case Read = 'leido';
    case Failed = 'fallido';
    case BlockedByLimit = 'bloqueado_por_limite';
    case Skipped = 'omitido';
    case Received = 'recibido';

    public function getLabel(): string
    {
        return match ($this) {
            self::Queued => 'En cola',
            self::Sent => 'Enviado',
            self::Delivered => 'Entregado',
            self::Read => 'Leído',
            self::Failed => 'Fallido',
            self::BlockedByLimit => 'Bloqueado por límite',
            self::Skipped => 'Omitido',
            self::Received => 'Recibido',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Queued => 'gray',
            self::Sent => 'info',
            self::Delivered, self::Read, self::Received => 'success',
            self::Failed, self::BlockedByLimit => 'danger',
            self::Skipped => 'warning',
        };
    }

    /** Orden de avance, para no retroceder estados (p. ej. leído → entregado). */
    public function rank(): int
    {
        return match ($this) {
            self::Queued => 0,
            self::Sent => 1,
            self::Delivered => 2,
            self::Read => 3,
            default => 10,
        };
    }

    /** Estados que cuentan como mensaje efectivamente enviado. */
    public static function billableValues(): array
    {
        return [self::Sent->value, self::Delivered->value, self::Read->value];
    }
}
