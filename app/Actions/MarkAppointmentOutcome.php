<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/** Marca una cita como completada o "no asistió" y mantiene el contador de inasistencias. */
class MarkAppointmentOutcome
{
    public function handle(Appointment $appointment, AppointmentStatus $outcome): Appointment
    {
        if (! in_array($outcome, [AppointmentStatus::Completed, AppointmentStatus::NoShow], true)) {
            throw new InvalidArgumentException('Resultado no válido.');
        }

        if ($appointment->status === AppointmentStatus::Cancelled) {
            throw new InvalidArgumentException('La cita está cancelada.');
        }

        return DB::transaction(function () use ($appointment, $outcome) {
            $wasNoShow = $appointment->status === AppointmentStatus::NoShow;
            $isNoShow = $outcome === AppointmentStatus::NoShow;

            $appointment->forceFill(['status' => $outcome])->save();

            $customer = $appointment->customer()->withoutGlobalScopes()->first();

            if ($isNoShow && ! $wasNoShow) {
                $customer->increment('no_show_count');

                // Al llegar al límite del negocio, se bloquean sus reservas en línea (el negocio puede desbloquear).
                $limit = (int) $appointment->business()->withoutGlobalScopes()->first()->setting('no_show_limit', 3);
                if ($limit > 0 && $customer->no_show_count >= $limit && ! $customer->blocked_at) {
                    $customer->forceFill(['blocked_at' => now(), 'block_reason' => "No asistió {$customer->no_show_count} veces sin avisar"])->save();
                }
            } elseif (! $isNoShow && $wasNoShow && $customer->no_show_count > 0) {
                $customer->decrement('no_show_count');
            }

            return $appointment;
        });
    }
}
