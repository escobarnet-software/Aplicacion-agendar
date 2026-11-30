<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum BusinessType: string implements HasLabel
{
    case Dental = 'clinica_dental';
    case Aesthetics = 'clinica_estetica';
    case Barbershop = 'barberia';
    case Salon = 'salon_belleza';
    case Physio = 'fisioterapia';
    case Psychology = 'psicologia';
    case Vet = 'veterinaria';
    case Other = 'otro';

    public function getLabel(): string
    {
        return match ($this) {
            self::Dental => 'Clínica dental',
            self::Aesthetics => 'Clínica de estética',
            self::Barbershop => 'Barbería',
            self::Salon => 'Salón de belleza',
            self::Physio => 'Fisioterapia',
            self::Psychology => 'Psicología',
            self::Vet => 'Veterinaria',
            self::Other => 'Otro',
        };
    }

    /** Cómo se le llama al cliente final según el rubro. */
    public function customerNoun(): string
    {
        return match ($this) {
            self::Dental, self::Aesthetics, self::Physio, self::Psychology => 'paciente',
            self::Vet => 'dueño de mascota',
            default => 'cliente',
        };
    }
}
