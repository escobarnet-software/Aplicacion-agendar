<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;

class ConfirmAppointment
{
    /** @param  string  $via  panel | whatsapp | enlace */
    public function handle(Appointment $appointment, string $via = 'panel'): Appointment
    {
        if ($appointment->status !== AppointmentStatus::Pending) {
            return $appointment;
        }

        $appointment->forceFill([
            'status' => AppointmentStatus::Confirmed,
            'confirmed_at' => now(),
            'confirmed_via' => $via,
        ])->save();

        return $appointment;
    }
}
