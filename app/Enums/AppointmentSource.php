<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum AppointmentSource: string implements HasLabel
{
    case Panel = 'panel';
    case PublicPage = 'pagina_publica';

    public function getLabel(): string
    {
        return match ($this) {
            self::Panel => 'Panel',
            self::PublicPage => 'Página de reservas',
        };
    }
}
