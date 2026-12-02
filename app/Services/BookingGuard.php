<?php

namespace App\Services;

use App\Enums\AppointmentStatus;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\ClientAccount;
use App\Models\Customer;
use Carbon\CarbonInterface;

/**
 * Reglas para que nadie aparte citas «a lo loco» desde la app o la página de reservas.
 * Cada regla devuelve un mensaje claro que explica por qué no se pudo y qué hacer.
 */
class BookingGuard
{
    /** Solicitudes esperando confirmación, sumando todos los negocios. */
    public const MAX_PENDING_TOTAL = 3;

    /** Solicitudes nuevas que una cuenta puede enviar en 24 horas. */
    public const MAX_REQUESTS_PER_DAY = 5;

    /** Cancelaciones del cliente en 30 días que activan una pausa de 7 días. */
    public const MAX_CLIENT_CANCELLATIONS = 4;

    public function check(ClientAccount $client, Business $business, CarbonInterface $start): ?string
    {
        $mine = fn () => Appointment::withoutGlobalScopes()
            ->whereHas('customer', fn ($q) => $q->withoutGlobalScopes()->where('client_account_id', $client->id));

        if ($client->isRestricted()) {
            return $client->restrictionMessage();
        }

        if (! $client->hasFullName()) {
            return 'Antes de reservar, escriba su nombre completo (nombre y apellido) en «Perfil».';
        }

        // 1. El negocio lo bloqueó (a mano o por inasistencias).
        $customer = Customer::withoutGlobalScopes()->where('business_id', $business->id)
            ->where(fn ($q) => $q->where('client_account_id', $client->id)->orWhere('phone', $client->phone))
            ->whereNotNull('blocked_at')
            ->first();

        if ($customer) {
            return "{$business->name} no recibe reservas en línea de su cuenta. Si cree que es un error, escríbales por WhatsApp.";
        }

        // 2. Pausa por cancelar muchas citas seguidas (aparta horarios y los suelta).
        $cancelled = $mine()->where('status', AppointmentStatus::Cancelled->value)
            ->whereIn('cancelled_via', ['enlace', 'whatsapp'])
            ->where('cancelled_at', '>=', now()->subDays(30))
            ->orderByDesc('cancelled_at')
            ->get(['cancelled_at']);

        if ($cancelled->count() >= self::MAX_CLIENT_CANCELLATIONS) {
            $until = $cancelled->first()->cancelled_at->addDays(7);

            if ($until->isFuture()) {
                return 'Canceló '.$cancelled->count().' citas en los últimos 30 días. Podrá enviar solicitudes nuevas desde el '
                    .$until->setTimezone($business->timezone)->locale('es')->translatedFormat('j \d\e F').'.';
            }
        }

        // 3. Demasiadas solicitudes en 24 horas.
        if ($mine()->where('source', 'pagina_publica')->where('created_at', '>=', now()->subDay())->count() >= self::MAX_REQUESTS_PER_DAY) {
            return 'Ya envió '.self::MAX_REQUESTS_PER_DAY.' solicitudes hoy. Intente de nuevo mañana.';
        }

        // 4. Solicitudes sin confirmar, sumando todos los negocios.
        $pending = $mine()->where('status', AppointmentStatus::Pending->value)->where('starts_at', '>', now())->count();

        if ($pending >= self::MAX_PENDING_TOTAL) {
            return "Tiene {$pending} solicitudes esperando confirmación. Espere a que se las confirmen o retire alguna en «Mis citas».";
        }

        $active = fn () => $mine()->where('business_id', $business->id)
            ->whereIn('status', [AppointmentStatus::Pending->value, AppointmentStatus::Confirmed->value])
            ->where('starts_at', '>', now());

        // 5. Una cita por día en el mismo negocio.
        $local = $start->copy()->setTimezone($business->timezone);
        $sameDay = $active()->whereBetween('starts_at', [$local->copy()->startOfDay(), $local->copy()->endOfDay()])->exists();

        if ($sameDay) {
            return "Ya tiene una cita ese día en {$business->name}. Si necesita otro servicio, menciónelo en el comentario o escríbales.";
        }

        // 6. Máximo de citas activas por negocio (lo decide el negocio).
        $max = (int) $business->setting('max_active_per_client', 3);
        $count = $active()->count();

        if ($count >= $max) {
            return "Ya tiene {$count} ".($count === 1 ? 'cita activa' : 'citas activas')." en {$business->name}. Puede ver o cancelar alguna desde «Mis citas».";
        }

        return null;
    }
}
