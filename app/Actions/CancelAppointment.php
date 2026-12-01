<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Jobs\SendReceiptEmail;
use App\Models\Appointment;

class CancelAppointment
{
    /** @param  string  $via  panel | whatsapp | enlace */
    public function handle(Appointment $appointment, string $via = 'panel', ?string $reason = null): Appointment
    {
        if (! $appointment->status->isActive()) {
            return $appointment;
        }

        $appointment->forceFill([
            'status' => AppointmentStatus::Cancelled,
            'cancelled_at' => now(),
            'cancelled_via' => $via,
            'cancel_reason' => $reason,
        ])->save();

        SendReceiptEmail::forAppointment($appointment, 'cancelada');

        return $appointment;
    }
}
