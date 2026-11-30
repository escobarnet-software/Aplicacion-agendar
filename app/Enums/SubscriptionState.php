<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum SubscriptionState: string implements HasColor, HasLabel
{
    case Trial = 'prueba';
    case Active = 'activa';
    case Grace = 'gracia';
    case ReadOnly = 'solo_lectura';
    case Suspended = 'suspendida';

    public function getLabel(): string
    {
        return match ($this) {
            self::Trial => 'En prueba',
            self::Active => 'Activa',
            self::Grace => 'Período de gracia',
            self::ReadOnly => 'Vencida (solo lectura)',
            self::Suspended => 'Suspendida',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Trial => 'info',
            self::Active => 'success',
            self::Grace => 'warning',
            self::ReadOnly, self::Suspended => 'danger',
        };
    }

    /** ¿El negocio puede crear/modificar datos y enviar mensajes? */
    public function isWritable(): bool
    {
        return in_array($this, [self::Trial, self::Active, self::Grace], true);
    }
}
