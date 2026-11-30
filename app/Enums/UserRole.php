<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasLabel
{
    case SuperAdmin = 'super_admin';
    case Owner = 'owner';
    case Professional = 'professional';
    case Receptionist = 'receptionist';

    public function getLabel(): string
    {
        return match ($this) {
            self::SuperAdmin => 'Súper administrador',
            self::Owner => 'Dueño',
            self::Professional => 'Profesional',
            self::Receptionist => 'Recepcionista',
        };
    }

    /** Roles que un dueño puede asignar a su equipo. */
    public static function teamRoles(): array
    {
        return [self::Owner, self::Professional, self::Receptionist];
    }
}
