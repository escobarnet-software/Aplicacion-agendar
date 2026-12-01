<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderStatus: string implements HasColor, HasLabel
{
    case Received = 'recibido';
    case Confirmed = 'confirmado';
    case Ready = 'listo';
    case Delivered = 'entregado';
    case Cancelled = 'cancelado';

    public function getLabel(): string
    {
        return match ($this) {
            self::Received => 'Por confirmar',
            self::Confirmed => 'En preparación',
            self::Ready => 'Listo para recoger',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function clientLabel(): string
    {
        return match ($this) {
            self::Received => 'Esperando confirmación',
            self::Confirmed => 'Confirmado: lo estamos preparando',
            self::Ready => '¡Listo! Puede pasar a recogerlo',
            self::Delivered => 'Entregado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Received => 'warning',
            self::Confirmed => 'info',
            self::Ready => 'success',
            self::Delivered => 'gray',
            self::Cancelled => 'gray',
        };
    }

    public function isActive(): bool
    {
        return in_array($this, [self::Received, self::Confirmed, self::Ready], true);
    }
}
