<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum TimeOffReason: string implements HasLabel
{
    case Vacation = 'vacaciones';
    case Lunch = 'almuerzo';
    case Holiday = 'feriado';
    case Sickness = 'incapacidad';
    case Other = 'otro';

    public function getLabel(): string
    {
        return match ($this) {
            self::Vacation => 'Vacaciones',
            self::Lunch => 'Almuerzo',
            self::Holiday => 'Feriado',
            self::Sickness => 'Incapacidad',
            self::Other => 'Otro',
        };
    }
}
