<?php

namespace App\Support;

class ElSalvador
{
    public const DEPARTMENTS = [
        'Ahuachapán', 'Cabañas', 'Chalatenango', 'Cuscatlán', 'La Libertad', 'La Paz', 'La Unión',
        'Morazán', 'San Miguel', 'San Salvador', 'San Vicente', 'Santa Ana', 'Sonsonate', 'Usulután',
    ];

    public static function departmentOptions(): array
    {
        return array_combine(self::DEPARTMENTS, self::DEPARTMENTS);
    }
}
