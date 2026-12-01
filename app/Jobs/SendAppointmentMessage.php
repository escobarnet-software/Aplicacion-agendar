<?php

namespace App\Jobs;

use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Messaging\AppointmentMessageComposer;
use App\Messaging\MessagingManager;
use App\Models\Appointment;
use App\Models\MessageLog;
use App\Services\PlanLimitService;
use App\Support\CurrentBusiness;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use RuntimeException;
use Throwable;

/**
 * Envía un mensaje de una cita. Nunca rompe el flujo de la cita:
 * si algo falla, queda registrado en message_logs.
 */
class SendAppointmentMessage implements ShouldQueue
{
    use Queueable;

    public int $tries = 4;

    public function __construct(
        public int $appointmentId,
        public MessageTemplate $template,
        public string $channel = 'whatsapp',
    ) {}

    /** Reintentos: 1 min, 5 min, 15 min. */
    public function backoff(): array
    {
        return [60, 300, 900];
    }

    public function handle(MessagingManager $messaging, AppointmentMessageComposer $composer, PlanLimitService $limits): void
    {
        $appointment = Appointment::withoutGlobalScopes()->with(['business.plan', 'customer', 'staff', 'service'])->find($this->appointmentId);

        if (! $appointment) {
            return;
        }

        $business = $appointment->business;

        app(CurrentBusiness::class)->runAs($business, function () use ($appointment, $business, $messaging, $composer, $limits) {
            $log = MessageLog::firstOrCreate(
                ['appointment_id' => $appointment->id, 'template' => $this->template->value, 'direction' => 'out'],
                [
                    'business_id' => $business->id,
                    'customer_id' => $appointment->customer_id,
                    'channel' => $this->channel,
                    'to' => $appointment->customer->phone,
                    'status' => MessageStatus::Queued,
                ],
            );

            // Idempotencia: si ya salió (o se decidió no enviarlo), no repetir.
            if ($log->status !== MessageStatus::Queued && $log->status !== MessageStatus::Failed) {
                return;
            }

            $skip = $this->skipReason($appointment);

            if ($skip !== null) {
                $log->update(['status' => MessageStatus::Skipped, 'error' => $skip]);

                return;
            }

            $channel = $messaging->channel($this->channel);

            if (! $channel->isAvailableFor($business)) {
                $log->update(['status' => MessageStatus::Skipped, 'error' => 'WhatsApp no está conectado.']);

                return;
            }

            // El cupo se reserva una sola vez por mensaje (no en cada reintento).
            if ((int) $log->attempts === 0) {
                $charged = $limits->reserveMessage($business);

                if ($charged === null) {
                    $log->update(['status' => MessageStatus::BlockedByLimit, 'error' => 'Se acabaron los mensajes del plan y los paquetes extra.']);

                    return;
                }

                $log->charged_to = $charged;
            }

            $result = $channel->sendTemplate($business, $composer->compose($appointment, $this->template));

            $log->attempts++;

            if ($result->ok) {
                $log->fill([
                    'status' => MessageStatus::Sent,
                    'provider_message_id' => $result->providerMessageId,
                    'estimated_cost' => $channel->estimatedCost(),
                    'response' => json_encode($result->response),
                    'error' => null,
                ])->save();

                return;
            }

            $log->fill([
                'status' => MessageStatus::Failed,
                'error' => $result->error,
                'response' => json_encode($result->response),
            ])->save();

            if ($result->retryable && $this->attempts() < $this->tries) {
                throw new RuntimeException($result->error ?? 'Error temporal de WhatsApp');
            }

            // Falla definitiva: el mensaje no salió, se devuelve al cupo.
            $limits->releaseMessage($business, $log->charged_to);
        });
    }

    protected function skipReason(Appointment $appointment): ?string
    {
        if (! $appointment->business->isWritable()) {
            return 'Suscripción vencida.';
        }

        if (! $appointment->customer->hasWhatsappConsent()) {
            return 'El cliente no autorizó mensajes por WhatsApp.';
        }

        if (! in_array($this->template, [MessageTemplate::BookingRequest, MessageTemplate::BookingConfirmation], true) && ! $appointment->status->isActive()) {
            return 'La cita ya no está activa.';
        }

        if ($appointment->starts_at->isPast()) {
            return 'La cita ya pasó.';
        }

        return null;
    }

    public function failed(?Throwable $e): void
    {
        MessageLog::withoutGlobalScopes()
            ->where('appointment_id', $this->appointmentId)
            ->where('template', $this->template->value)
            ->where('direction', 'out')
            ->update(['status' => MessageStatus::Failed, 'error' => mb_substr($e?->getMessage() ?? 'Error', 0, 250)]);
    }
}
