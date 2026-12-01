<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Enums\MessageTemplate;
use App\Jobs\SendAppointmentMessage;
use App\Jobs\SendReceiptEmail;
use App\Models\Appointment;
use App\Services\AuditLogger;

/**
 * Solo el negocio confirma una cita (dueño, recepción o el profesional desde el panel).
 * El cliente nunca la confirma: envía una solicitud y, como mucho, avisa que asistirá.
 */
class ConfirmAppointment
{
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

        app(AuditLogger::class)->log('cita.confirmada', $appointment, [], $appointment->business);

        SendAppointmentMessage::dispatch($appointment->id, MessageTemplate::BookingConfirmation)->afterCommit();
        SendReceiptEmail::forAppointment($appointment, 'confirmada');

        return $appointment;
    }
}
