<?php

namespace App\Exceptions;

use RuntimeException;

class SlotUnavailableException extends RuntimeException
{
    public static function taken(): self
    {
        return new self('Ese horario se acaba de ocupar. Por favor elija otro.');
    }

    public static function outsideHours(): self
    {
        return new self('El profesional no atiende en ese horario.');
    }

    public static function noStaff(): self
    {
        return new self('No hay profesionales disponibles para ese horario.');
    }
}
