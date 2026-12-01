<?php

namespace App\Messaging;

use App\Enums\MessageTemplate;
use App\Models\Appointment;
use Illuminate\Support\Str;

/** Arma las variables de cada plantilla a partir de una cita. */
class AppointmentMessageComposer
{
    /** El cliente avisa que asistirá (no confirma la cita: eso lo hace el negocio). */
    public const PAYLOAD_CONFIRM = 'CONFIRMAR';

    public const PAYLOAD_CANCEL = 'CANCELAR';

    public function compose(Appointment $appointment, MessageTemplate $template): OutgoingTemplate
    {
        $business = $appointment->business;
        $customer = $appointment->customer;
        $start = $appointment->localStart()->locale('es');
        $firstName = Str::of($customer->name)->trim()->explode(' ')->first() ?: $customer->name;
        $date = $start->translatedFormat('l j \d\e F');
        $time = $start->format('g:i').' '.($start->hour < 12 ? 'a. m.' : 'p. m.');
        $token = $appointment->public_token;

        return match ($template) {
            MessageTemplate::BookingRequest => new OutgoingTemplate(
                template: $template,
                to: $customer->phone,
                bodyParams: [$firstName, $business->name, $date, $time, $appointment->service->name],
                urlSuffix: $token,
                fallbackText: "Hola {$firstName}, recibimos su solicitud de cita en {$business->name} para el {$date} a las {$time} ({$appointment->service->name}). Todavía NO está confirmada: el negocio la revisará y le avisaremos por aquí. Ver su solicitud: {$appointment->manageUrl()}",
            ),
            MessageTemplate::BookingConfirmation => new OutgoingTemplate(
                template: $template,
                to: $customer->phone,
                bodyParams: [$firstName, $business->name, $date, $time, $appointment->service->name],
                urlSuffix: $token,
                fallbackText: "Hola {$firstName}, {$business->name} confirmó su cita para el {$date} a las {$time} ({$appointment->service->name}). Para cancelar o reprogramar: {$appointment->manageUrl()}",
            ),
            MessageTemplate::Reminder24h => new OutgoingTemplate(
                template: $template,
                to: $customer->phone,
                bodyParams: [$firstName, $business->name, $date, $time, $appointment->staff->name],
                quickReplies: [self::PAYLOAD_CONFIRM.':'.$token, self::PAYLOAD_CANCEL.':'.$token],
                fallbackText: "Hola {$firstName}, le recordamos su cita en {$business->name} el {$date} a las {$time} con {$appointment->staff->name}. ¿Asistirá? Responda «Sí asistiré» o «Cancelar».",
            ),
            MessageTemplate::Reminder2h => new OutgoingTemplate(
                template: $template,
                to: $customer->phone,
                bodyParams: [$firstName, $business->name, $time, $business->address ?: 'nuestro local'],
                fallbackText: "Hola {$firstName}, su cita en {$business->name} es hoy a las {$time}. ¡Le esperamos!",
            ),
            default => throw new \InvalidArgumentException('Plantilla no soportada.'),
        };
    }
}
