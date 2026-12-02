<?php

namespace App\Actions;

use App\Enums\AppointmentSource;
use App\Enums\AppointmentStatus;
use App\Enums\MessageTemplate;
use App\Enums\UserRole;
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
use App\Notifications\NewOnlineBooking;
use App\Services\AvailabilityService;
use App\Support\Phone;
use Carbon\CarbonInterface;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

class BookAppointment
{
    public function __construct(protected AvailabilityService $availability) {}

    /**
     * Crea una cita de forma segura ante reservas simultáneas.
     *
     * @param  array{name: string, phone: string, email?: ?string, whatsapp_consent?: bool}  $customerData
     */
    public function handle(
        Business $business,
        Service $service,
        ?Staff $staff,
        CarbonInterface $start,
        array $customerData,
        AppointmentSource $source = AppointmentSource::Panel,
        ?string $notes = null,
        ?User $createdBy = null,
        ?Customer $customer = null,
        bool $outsideHours = false,
        ?int $partySize = null,
        array $details = [],
    ): Appointment {
        if (! $business->isWritable()) {
            throw new BusinessReadOnlyException;
        }

        $enforceRules = $source === AppointmentSource::PublicPage;
        // El cliente solo envía una solicitud (pendiente); lo que crea el negocio ya nace confirmado.
        $byBusiness = $source !== AppointmentSource::PublicPage;

        // Mesas extra que se juntan cuando el grupo no cabe en una sola.
        $join = [];

        if ($partySize !== null && $staff !== null && $staff->capacity !== null && $staff->capacity < $partySize) {
            if (! $this->availability->canJoinTables($business)) {
                throw new SlotUnavailableException("En {$staff->name} caben {$staff->capacity} personas. Elija otra opción.");
            }
            $staff = null; // se busca la mejor combinación a esa hora
        }

        if ($staff === null) {
            [$staff, $join] = $this->pickStaffAndTables($business, $service, $start, $enforceRules, $partySize);
        }

        try {
            $appointment = DB::transaction(function () use ($business, $service, $staff, $start, $customerData, $source, $notes, $createdBy, $customer, $enforceRules, $byBusiness, $outsideHours, $partySize, $details, $join) {
                // Bloqueo de la fila del profesional: serializa reservas concurrentes.
                Staff::withoutGlobalScopes()->whereKey($staff->id)->lockForUpdate()->first();

                // El negocio puede poner una cita fuera del horario normal (solo se evitan choques).
                if ($outsideHours && $byBusiness) {
                    if ($reason = $this->availability->conflictOutsideHours($staff, $service, $start)) {
                        throw new SlotUnavailableException($reason);
                    }
                } elseif (! $this->availability->isAvailable($staff, $service, $start, null, $enforceRules)) {
                    throw SlotUnavailableException::taken();
                }

                foreach ($join as $tableId) {
                    $table = Staff::withoutGlobalScopes()->whereKey($tableId)->lockForUpdate()->first();
                    if (! $table || ! $this->availability->isAvailable($table, $service, $start, null, $enforceRules)) {
                        throw SlotUnavailableException::taken();
                    }
                }

                $customer ??= $this->resolveCustomer($business, $customerData);
                $duration = $service->durationFor($staff);
                $end = $start->copy()->addMinutes($duration);

                $appointment = Appointment::withoutGlobalScopes()->create([
                    'business_id' => $business->id,
                    'customer_id' => $customer->id,
                    'staff_id' => $staff->id,
                    'service_id' => $service->id,
                    'starts_at' => $start,
                    'ends_at' => $end,
                    'blocked_until' => $end->copy()->addMinutes($service->buffer_minutes),
                    'status' => $byBusiness ? AppointmentStatus::Confirmed : AppointmentStatus::Pending,
                    'confirmed_at' => $byBusiness ? now() : null,
                    'confirmed_via' => $byBusiness ? 'panel' : null,
                    'source' => $source,
                    'price' => $service->priceFor($staff),
                    'notes' => $notes,
                    'created_by' => $createdBy?->id,
                    'party_size' => $partySize,
                    'details' => $details ?: null,
                    'deposit_amount' => ($deposit = $byBusiness ? 0.0 : $business->depositFor((float) $service->priceFor($staff), $service->deposit_amount !== null ? (float) $service->deposit_amount : null)) > 0 ? $deposit : null,
                    'deposit_status' => $deposit > 0 ? 'pendiente' : null,
                ]);

                if ($join !== []) {
                    $appointment->extraTables()->attach($join);
                }

                return $appointment;
            });
        } catch (QueryException $e) {
            // 23P01 = violación del exclusion constraint (traslape).
            if (in_array($e->getCode(), ['23P01', '40001', '40P01'], true)) {
                throw SlotUnavailableException::taken();
            }

            throw $e;
        }

        SendAppointmentMessage::dispatch($appointment->id, $byBusiness ? MessageTemplate::BookingConfirmation : MessageTemplate::BookingRequest)->afterCommit();
        SendReceiptEmail::forAppointment($appointment, $byBusiness ? 'confirmada' : 'solicitada');

        if ($source === AppointmentSource::PublicPage) {
            $this->notifyTeam($business, $appointment);
        }

        return $appointment;
    }

    /** Avisa al dueño, a recepción y al profesional de la cita. */
    public function notifyTeam(Business $business, Appointment $appointment): void
    {
        try {
            User::query()
                ->where('business_id', $business->id)
                ->where('is_active', true)
                ->where(fn ($q) => $q->whereIn('role', [UserRole::Owner->value, UserRole::Receptionist->value])
                    ->orWhere('id', Staff::withoutGlobalScopes()->whereKey($appointment->staff_id)->value('user_id')))
                ->get()
                ->each(fn (User $user) => $user->notify(new NewOnlineBooking($appointment)));
        } catch (\Throwable $e) {
            report($e); // un aviso fallido nunca debe impedir la reserva
        }
    }

    /** @return array{0: Staff, 1: array<int, int>} mesa/profesional principal y mesas extra juntadas */
    protected function pickStaffAndTables(Business $business, Service $service, CarbonInterface $start, bool $enforceRules, ?int $partySize = null): array
    {
        $local = $start->copy()->setTimezone($business->timezone);
        $slots = $this->availability->slotsForDay($business, $service, null, $local, $enforceRules, $partySize);

        foreach ($slots as $slot) {
            if ($slot['start']->equalTo($start)) {
                return [Staff::withoutGlobalScopes()->findOrFail($slot['staff_id']), $slot['join'] ?? []];
            }
        }

        // Hora fuera de la cuadrícula (desde el panel): primer profesional libre.
        foreach ($this->availability->candidateStaff($service, null, $partySize) as $candidate) {
            if ($this->availability->isAvailable($candidate, $service, $start, null, $enforceRules)) {
                return [$candidate, []];
            }
        }

        throw SlotUnavailableException::noStaff();
    }

    protected function resolveCustomer(Business $business, array $data): Customer
    {
        $phone = Phone::normalize($data['phone'] ?? null)
            ?? throw new \InvalidArgumentException('Teléfono inválido.');

        $customer = Customer::withoutGlobalScopes()->firstOrNew([
            'business_id' => $business->id,
            'phone' => $phone,
        ]);

        $customer->name = $data['name'] ?? $customer->name;

        if (! empty($data['email'])) {
            $customer->email = $data['email'];
        }

        if (($data['whatsapp_consent'] ?? false) && $customer->whatsapp_consent_at === null) {
            $customer->whatsapp_consent_at = now();
        }

        $customer->save();

        return $customer;
    }
}
