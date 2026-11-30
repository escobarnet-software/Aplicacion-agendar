<?php

namespace App\Models\Concerns;

/**
 * Al guardar, convierte cualquier fecha a la zona de la aplicación (UTC).
 * Sin esto, una cita a las 8:00 a. m. de El Salvador se guardaría como 8:00 UTC.
 */
trait StoresDatesInUtc
{
    public function fromDateTime($value)
    {
        return empty($value) ? $value : $this->asDateTime($value)
            ->setTimezone(config('app.timezone'))
            ->format($this->getDateFormat());
    }
}
