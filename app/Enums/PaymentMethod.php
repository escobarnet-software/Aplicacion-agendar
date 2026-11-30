<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case Transfer = 'transferencia';
    case Cash = 'efectivo';
    case Card = 'tarjeta';

    public function getLabel(): string
    {
        return match ($this) {
            self::Transfer => 'Transferencia',
            self::Cash => 'Efectivo',
            self::Card => 'Tarjeta',
        };
    }
}
