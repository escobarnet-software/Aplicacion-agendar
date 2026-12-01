<?php

namespace App\Jobs;

use App\Actions\CancelAppointment;
use App\Enums\AppointmentStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Messaging\AppointmentMessageComposer;
use App\Messaging\MessagingManager;
use App\Models\Appointment;
use App\Models\Business;
use App\Models\MessageLog;
use App\Models\WhatsappAccount;
use App\Support\CurrentBusiness;
use App\Support\Phone;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/** Procesa estados de entrega y respuestas a los botones «Sí asistiré» / «Cancelar». */
class ProcessWhatsAppWebhook implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public array $payload) {}

    public function handle(): void
    {
        foreach ($this->payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];
                $phoneNumberId = $value['metadata']['phone_number_id'] ?? null;

                if (! $phoneNumberId) {
                    continue;
                }

                $account = WhatsappAccount::withoutGlobalScopes()->with('business')->where('phone_number_id', $phoneNumberId)->first();

                if (! $account) {
                    continue;
                }

                app(CurrentBusiness::class)->runAs($account->business, function () use ($value, $account) {
                    foreach ($value['statuses'] ?? [] as $status) {
                        $this->handleStatus($status);
                    }

                    foreach ($value['messages'] ?? [] as $message) {
                        $this->handleMessage($account->business, $message);
                    }
                });
            }
        }
    }

    protected function handleStatus(array $status): void
    {
        $log = MessageLog::where('provider_message_id', $status['id'] ?? '')->first();

        if (! $log) {
            return;
        }

        $new = match ($status['status'] ?? null) {
            'sent' => MessageStatus::Sent,
            'delivered' => MessageStatus::Delivered,
            'read' => MessageStatus::Read,
            'failed' => MessageStatus::Failed,
            default => null,
        };

        if ($new === null) {
            return;
        }

        // No retroceder: un "entregado" tardío no pisa un "leído".
        if ($new !== MessageStatus::Failed && $new->rank() <= $log->status->rank()) {
            return;
        }

        $log->update([
            'status' => $new,
            'error' => $new === MessageStatus::Failed ? mb_substr((string) ($status['errors'][0]['title'] ?? 'Falló la entrega'), 0, 250) : $log->error,
        ]);
    }

    protected function handleMessage(Business $business, array $message): void
    {
        $payload = match ($message['type'] ?? null) {
            'button' => $message['button']['payload'] ?? null,
            'interactive' => $message['interactive']['button_reply']['id'] ?? null,
            default => null,
        };

        $from = isset($message['from']) ? '+'.ltrim($message['from'], '+') : null;

        if (! $payload || ! str_contains($payload, ':')) {
            return;
        }

        [$action, $token] = explode(':', $payload, 2);

        $appointment = Appointment::where('public_token', $token)->first();

        if (! $appointment) {
            return;
        }

        // Evita procesar dos veces el mismo mensaje entrante.
        $already = MessageLog::where('provider_message_id', $message['id'] ?? '')->where('direction', 'in')->exists();

        if ($already) {
            return;
        }

        $reply = null;

        if ($action === AppointmentMessageComposer::PAYLOAD_CONFIRM) {
            // El cliente no confirma la cita (eso lo hace el negocio): solo avisa que asistirá.
            if ($appointment->status === AppointmentStatus::Confirmed) {
                $appointment->forceFill(['attendance_ack_at' => now()])->save();
                $reply = '¡Gracias! Le avisamos a '.$business->name.' que usted sí asistirá. Le esperamos.';
            } elseif ($appointment->status === AppointmentStatus::Pending) {
                $reply = 'Gracias. Su solicitud todavía está pendiente: '.$business->name.' debe confirmarla y le avisaremos por aquí.';
            } else {
                $reply = 'Esta cita ya no está activa. Si desea una nueva, puede reservar en '.$business->publicUrl();
            }
        } elseif ($action === AppointmentMessageComposer::PAYLOAD_CANCEL) {
            if ($appointment->status->isActive()) {
                app(CancelAppointment::class)->handle($appointment, 'whatsapp', 'Cancelada por el cliente desde WhatsApp');
                $reply = 'Su cita fue cancelada. Si desea reprogramar, puede hacerlo aquí: '.$business->publicUrl();
            } else {
                $reply = 'Esta cita ya estaba cancelada o finalizada.';
            }
        } else {
            return;
        }

        MessageLog::create([
            'business_id' => $business->id,
            'appointment_id' => $appointment->id,
            'customer_id' => $appointment->customer_id,
            'channel' => 'whatsapp',
            'direction' => 'in',
            'template' => MessageTemplate::Inbound,
            'to' => $from,
            'status' => MessageStatus::Received,
            'provider_message_id' => $message['id'] ?? null,
            'response' => $action,
        ]);

        // Respuesta dentro de la ventana de 24 h: no requiere plantilla.
        if ($reply && $from && Phone::normalize($from)) {
            $result = app(MessagingManager::class)->channel('whatsapp')->sendText($business, $from, $reply);

            MessageLog::create([
                'business_id' => $business->id,
                'appointment_id' => $appointment->id,
                'customer_id' => $appointment->customer_id,
                'channel' => 'whatsapp',
                'direction' => 'out',
                'template' => MessageTemplate::Reply,
                'to' => $from,
                'status' => $result->ok ? MessageStatus::Sent : MessageStatus::Failed,
                'provider_message_id' => $result->providerMessageId,
                'error' => $result->error,
            ]);
        }
    }
}
