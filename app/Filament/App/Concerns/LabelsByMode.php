<?php

namespace App\Filament\App\Concerns;

use App\Enums\BookingMode;
use App\Models\Business;
use Filament\Facades\Filament;

/** Nombres del panel según el rubro del negocio actual (Mesas, Habitaciones, Canchas…). */
trait LabelsByMode
{
    public static function mode(): BookingMode
    {
        $tenant = Filament::getTenant();

        return $tenant instanceof Business ? $tenant->mode() : BookingMode::Appointments;
    }
}
