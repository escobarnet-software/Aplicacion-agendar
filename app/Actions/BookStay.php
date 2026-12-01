<?php

namespace App\Actions;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\MessageTemplate;
use App\Exceptions\BusinessReadOnlyException;
use App\Exceptions\SlotUnavailableException;
use App\Jobs\SendAppointmentMessage;
use App\Jobs\SendReceiptEmail;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\Customer;
use App\Models\Service;
use App\Models\Staff;
use App\Models\User;
use App\Services\StayAvailability;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Reserva de hospedaje: tipo de habitación + entrada + salida + huéspedes. */
class BookStay
{
    public function __construct(protected StayAvailability $stays) {}

    public function handle(
        Business $business,
        Service $roomType,
        string $checkin,
        string $checkout,
        int $guests,
        Customer $customer,
        AppointmentSource $source = AppointmentSource::PublicPage,
        ?string $notes = null,
        ?User $createdBy = null,
        ?Staff $room = null,
    ): Appointment {
        if (! $business->isWritable()) {
            throw new BusinessReadOnlyException;
        }

        $byBusiness = $source !== AppointmentSource::PublicPage;

        if ($reason = $this->stays->validateDates($business, $checkin, $checkout, ! $byBusiness)) {
            throw new SlotUnavailableException($reason);
        }

        [$start, $end] = $this->stays->range($business, $checkin, $checkout);
        $nights = $this->stays->nights($checkin, $checkout);
        $price = round((float) $roomType->price * $nights, 2);
        $deposit = $byBusiness ? 0.0 : $business->depositFor($price, $roomType->deposit_amount !== null ? (float) $roomType->deposit_amount : null);

        try {
            $appointment = DB::transaction(function () use ($business, $roomType, $start, $end, $guests, $customer, $source, $notes, $createdBy, $room, $byBusiness, $price, $deposit, $nights) {
                $candidates = $room ? collect([$room]) : $this->stays->freeRooms($roomType, $start, $end, $guests);

                // Bloquea las habitaciones candidatas y toma la primera que siga libre.
                foreach ($candidates as $candidate) {
                    Staff::withoutGlobalScopes()->whereKey($candidate->id)->lockForUpdate()->first();

                    if (! $this->stays->isFree($candidate, $start, $end)) {
                        continue;
                    }

                    if ($candidate->capacity !== null && $candidate->capacity < $guests) {
                        continue;
                    }

                    return Appointment::withoutGlobalScopes()->create([
                        'business_id' => $business->id,
                        'customer_id' => $customer->id,
                        'staff_id' => $candidate->id,
                        'service_id' => $roomType->id,
                        'party_size' => $guests,
                        'starts_at' => $start,
                        'ends_at' => $end,
                        'blocked_until' => $end,
                        'status' => $byBusiness ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
                        'confirmed_at' => $byBusiness ? now() : null,
                        'confirmed_via' => $byBusiness ? 'panel' : null,
                        'source' => $source,
                        'price' => $price,
                        'notes' => $notes,
                        'created_by' => $createdBy?->id,
                        'details' => ['nights' => $nights],
                        'deposit_amount' => $deposit > 0 ? $deposit : null,
                        'deposit_status' => $deposit > 0 ? 'pendiente' : null,
                    ]);
                }

                throw new SlotUnavailableException('Ya no quedan habitaciones de ese tipo para esas fechas. Pruebe otras fechas u otro tipo.');
            });
        } catch (QueryException $e) {
            if (in_array($e->getCode(), ['23P01', '40001', '40P01'], true)) {
                throw new SlotUnavailableException('Esa habitación se acaba de ocupar. Intente de nuevo.');
            }

            throw $e;
        }

        SendAppointmentMessage::dispatch($appointment->id, $byBusiness ? MessageTemplate::BookingConfirmation : MessageTemplate::BookingRequest)->afterCommit();
        SendReceiptEmail::forAppointment($appointment, $byBusiness ? 'confirmada' : 'solicitada');

        if (! $byBusiness) {
            app(BookAppointment::class)->notifyTeam($business, $appointment);
        }

        return $appointment;
    }
}
