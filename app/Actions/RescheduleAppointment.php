<?php

namespace App\Actions;

use App\Enums\AppointmentStatus;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Models\Appointment;
use App\Models\Staff;
use App\Services\AuditLogger;
use App\Services\AvailabilityService;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class RescheduleAppointment
{
    public function __construct(protected AvailabilityService $availability) {}

    public function handle(Appointment $appointment, CarbonInterface $start, ?Staff $staff = null, bool $enforceBookingRules = false): Appointment
    {
        if ($appointment->extraTables()->exists()) {
            throw new SlotUnavailableException('Esta reserva usa varias mesas juntas. Para cambiarla de hora, cancélela y créela de nuevo.');
        }

        $business = $appointment->business;

        if (! $business->isWritable()) {
            throw new BusinessReadOnlyException;
        }

        if (! $appointment->status->isActive()) {
            throw new SlotUnavailableException('Solo se pueden mover citas pendientes o confirmadas.');
        }

        $staff ??= $appointment->staff;
        $service = $appointment->service;
        $previous = $appointment->starts_at;

        try {
            DB::transaction(function () use ($appointment, $start, $staff, $service, $enforceBookingRules) {
                Staff::withoutGlobalScopes()->whereKey($staff->id)->lockForUpdate()->first();

                if (! $this->availability->isAvailable($staff, $service, $start, $appointment->id, $enforceBookingRules)) {
                    throw SlotUnavailableException::taken();
                }

                $end = $start->copy()->addMinutes($service->durationFor($staff));

                $appointment->fill([
                    'staff_id' => $staff->id,
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'blocked_until' => $end->copy()->addMinutes($service->buffer_minutes),
                    // Si la mueve el cliente, vuelve a ser una solicitud que el negocio debe confirmar.
                    // Si la mueve el negocio, queda confirmada con la nueva hora.
                    'status' => $enforceBookingRules ? AppointmentStatus::Pending : AppointmentStatus::Confirmed,
                    'confirmed_at' => $enforceBookingRules ? null : now(),
                    'confirmed_via' => $enforceBookingRules ? null : 'panel',
                    'attendance_ack_at' => null,
                    'reminder_24h_sent_at' => null,
                    'reminder_2h_sent_at' => null,
                ])->save();
            });
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23P01', '40001', '40P01'], true)) {
                throw SlotUnavailableException::taken();
            }

            throw $e;
        }

        app(AuditLogger::class)->log('cita.reprogramada', $appointment, [
            'antes' => $previous->toIso8601String(),
            'despues' => $appointment->starts_at->toIso8601String(),
        ], $business);

        return $appointment->refresh();
    }
}
