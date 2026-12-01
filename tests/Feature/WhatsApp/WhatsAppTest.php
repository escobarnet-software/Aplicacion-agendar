<?php

use App\Enums\AppointmentStatus;
use App\Enums\MessageStatus;
use App\Enums\MessageTemplate;
use App\Jobs\SendAppointmentMessage;
use App\Messaging\AppointmentMessageComposer;
use App\Messaging\MessagingManager;
use App\Models\Appointment;
use App\Models\Customer;
use App\Models\MessageLog;
use App\Models\MessageUsage;
use App\Models\WhatsappAccount;
use App\Notifications\MessageLimitWarning;
use App\Services\AvailabilityService;
use App\Services\PlanLimitService;
use App\Support\WebhookToken;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Queue;

beforeEach(function () {
    $this->business = business();
    $this->owner = user($this->business);
    $this->staff = staffMember($this->business);
    $this->service = service($this->business, 30, 0, [$this->staff]);
    $this->account = WhatsappAccount::withoutGlobalScopes()->create([
        'business_id' => $this->business->id,
        'phone_number_id' => '111222333444555',
        'access_token' => 'token-secreto',
        'status' => WhatsappAccount::STATUS_CONNECTED,
    ]);
    $this->customer = Customer::withoutGlobalScopes()->create([
        'business_id' => $this->business->id, 'name' => 'María José Rivas', 'phone' => '+50370001234', 'whatsapp_consent_at' => now(),
    ]);
    $this->appointment = Appointment::withoutGlobalScopes()->create([
        'business_id' => $this->business->id, 'customer_id' => $this->customer->id, 'staff_id' => $this->staff->id,
        'service_id' => $this->service->id, 'starts_at' => sv('2026-12-08 09:00'), 'ends_at' => sv('2026-12-08 09:30'),
    ]);
});

function webhookPayload(string $phoneNumberId, array $value): array
{
    return ['object' => 'whatsapp_business_account', 'entry' => [['id' => 'WABA', 'changes' => [['field' => 'messages', 'value' => array_merge(['metadata' => ['phone_number_id' => $phoneNumberId]], $value)]]]]];
}

function postWebhook($test, array $payload, ?string $secret = 'secreto-de-prueba')
{
    $body = json_encode($payload);
    $headers = ['CONTENT_TYPE' => 'application/json'];
    if ($secret) {
        $headers['HTTP_X_HUB_SIGNATURE_256'] = 'sha256='.hash_hmac('sha256', $body, $secret);
    }

    return $test->call('POST', '/webhooks/whatsapp', [], [], [], $headers, $body);
}

function buttonReply(string $payload, string $id = 'wamid.IN1'): array
{
    return ['messages' => [['from' => '50370001234', 'id' => $id, 'type' => 'button', 'button' => ['payload' => $payload, 'text' => 'x']]]];
}

// ---- Webhook ----

it('verifica la URL del webhook con el token global o el del negocio', function () {
    $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=token-verificacion&hub.challenge=123')->assertOk()->assertSee('123');
    $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token='.WebhookToken::for($this->business).'&hub.challenge=456')->assertOk()->assertSee('456');
    $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=otro&hub.challenge=1')->assertForbidden();
    $this->get('/webhooks/whatsapp?hub.mode=subscribe&hub.verify_token=neg'.$this->business->id.'-'.str_repeat('a', 24).'&hub.challenge=1')->assertForbidden();
});

it('rechaza eventos sin firma o con firma inválida', function () {
    Http::fake();
    $payload = webhookPayload('111222333444555', buttonReply('CONFIRMAR:'.$this->appointment->public_token));

    postWebhook($this, $payload, null)->assertForbidden();
    postWebhook($this, $payload, 'secreto-falso')->assertForbidden();

    expect($this->appointment->fresh()->status)->toBe(AppointmentStatus::Pending);
});

it('el botón «Sí asistiré» no confirma una solicitud: eso lo hace el negocio', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.REPLY']]])]);

    postWebhook($this, webhookPayload('111222333444555', buttonReply('CONFIRMAR:'.$this->appointment->public_token)))->assertOk();

    $fresh = $this->appointment->fresh();
    expect($fresh->status)->toBe(AppointmentStatus::Pending)
        ->and($fresh->attendance_ack_at)->toBeNull()
        ->and(MessageLog::withoutGlobalScopes()->where('direction', 'in')->count())->toBe(1);

    Http::assertSent(fn ($r) => $r['type'] === 'text' && str_contains($r['text']['body'], 'pendiente'));
});

it('en una cita confirmada, «Sí asistiré» solo registra que el cliente viene', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.REPLY']]])]);
    $this->appointment->forceFill(['status' => AppointmentStatus::Confirmed, 'confirmed_via' => 'panel'])->save();

    postWebhook($this, webhookPayload('111222333444555', buttonReply('CONFIRMAR:'.$this->appointment->public_token)))->assertOk();

    $fresh = $this->appointment->fresh();
    expect($fresh->status)->toBe(AppointmentStatus::Confirmed)
        ->and($fresh->confirmed_via)->toBe('panel')
        ->and($fresh->attendance_ack_at)->not->toBeNull();

    Http::assertSent(fn ($r) => $r['type'] === 'text' && str_contains($r['text']['body'], 'sí asistirá'));
});

it('cancela la cita y libera el horario cuando el cliente toca Cancelar', function () {
    Http::fake();

    postWebhook($this, webhookPayload('111222333444555', buttonReply('CANCELAR:'.$this->appointment->public_token)))->assertOk();

    expect($this->appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled)
        ->and($this->appointment->fresh()->cancelled_via)->toBe('whatsapp')
        ->and(app(AvailabilityService::class)->isAvailable($this->staff, $this->service, sv('2026-12-08 09:00')))->toBeTrue();
});

it('no procesa dos veces el mismo mensaje entrante', function () {
    Http::fake();
    $payload = webhookPayload('111222333444555', buttonReply('CONFIRMAR:'.$this->appointment->public_token));

    postWebhook($this, $payload);
    postWebhook($this, $payload);

    expect(MessageLog::withoutGlobalScopes()->where('direction', 'in')->count())->toBe(1);
});

it('un botón con el token de otro negocio no toca nada', function () {
    Http::fake();
    $other = business();
    WhatsappAccount::withoutGlobalScopes()->create(['business_id' => $other->id, 'phone_number_id' => '999', 'access_token' => 'x', 'status' => 'conectado']);

    postWebhook($this, webhookPayload('999', buttonReply('CANCELAR:'.$this->appointment->public_token)))->assertOk();

    expect($this->appointment->fresh()->status)->toBe(AppointmentStatus::Pending);
});

it('acepta la firma con el secreto de la app propia del negocio', function () {
    Http::fake();
    $this->account->update(['app_secret' => 'secreto-del-negocio']);

    postWebhook($this, webhookPayload('111222333444555', buttonReply('CANCELAR:'.$this->appointment->public_token)), 'secreto-del-negocio')->assertOk();

    expect($this->appointment->fresh()->status)->toBe(AppointmentStatus::Cancelled);
});

it('actualiza los estados de entrega sin retroceder', function () {
    $log = MessageLog::withoutGlobalScopes()->create([
        'business_id' => $this->business->id, 'appointment_id' => $this->appointment->id, 'template' => MessageTemplate::Reminder24h,
        'status' => MessageStatus::Sent, 'provider_message_id' => 'wamid.OUT1',
    ]);
    $status = fn ($s) => webhookPayload('111222333444555', ['statuses' => [['id' => 'wamid.OUT1', 'status' => $s]]]);

    postWebhook($this, $status('read'));
    expect($log->fresh()->status)->toBe(MessageStatus::Read);

    postWebhook($this, $status('delivered'));
    expect($log->fresh()->status)->toBe(MessageStatus::Read);
});

// ---- Envío de mensajes ----

it('envía la plantilla de recordatorio con los botones y registra el mensaje', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.ABC']]])]);

    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::Reminder24h);

    Http::assertSent(function ($r) {
        return str_contains($r->url(), '/111222333444555/messages')
            && $r->hasHeader('Authorization', 'Bearer token-secreto')
            && $r['to'] === '50370001234'
            && $r['template']['name'] === 'recordatorio_24h'
            && $r['template']['components'][0]['parameters'][0]['text'] === 'María'
            && $r['template']['components'][1]['parameters'][0]['payload'] === 'CONFIRMAR:'.$this->appointment->public_token
            && $r['template']['components'][2]['parameters'][0]['payload'] === 'CANCELAR:'.$this->appointment->public_token;
    });

    $log = MessageLog::withoutGlobalScopes()->sole();
    expect($log->status)->toBe(MessageStatus::Sent)
        ->and($log->provider_message_id)->toBe('wamid.ABC')
        ->and(MessageUsage::withoutGlobalScopes()->value('sent'))->toBe(1);
});

it('no envía si el cliente no dio permiso de WhatsApp', function () {
    Http::fake();
    $this->customer->update(['whatsapp_consent_at' => null]);

    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::Reminder24h);

    Http::assertNothingSent();
    expect(MessageLog::withoutGlobalScopes()->sole()->status)->toBe(MessageStatus::Skipped);
});

it('no envía si el negocio no conectó WhatsApp', function () {
    Http::fake();
    $this->account->delete();

    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::BookingConfirmation);

    Http::assertNothingSent();
    expect(MessageLog::withoutGlobalScopes()->sole()->status)->toBe(MessageStatus::Skipped);
});

it('un error de Meta queda registrado y la cita sigue intacta', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['error' => ['code' => 132001, 'message' => 'Template does not exist']], 400)]);

    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::Reminder24h);

    $log = MessageLog::withoutGlobalScopes()->sole();
    expect($log->status)->toBe(MessageStatus::Failed)
        ->and($log->error)->toContain('plantilla')
        ->and($this->appointment->fresh()->status)->toBe(AppointmentStatus::Pending)
        ->and(MessageUsage::withoutGlobalScopes()->value('sent'))->toBe(0); // el cupo se devuelve
});

it('un error temporal de Meta se reintenta', function () {
    Http::fake(['graph.facebook.com/*' => Http::response([], 503)]);

    expect(fn () => (new SendAppointmentMessage($this->appointment->id, MessageTemplate::Reminder24h))->handle(
        app(MessagingManager::class), app(AppointmentMessageComposer::class), app(PlanLimitService::class),
    ))->toThrow(RuntimeException::class);
});

it('no repite un mensaje que ya salió', function () {
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.1']]])]);

    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::Reminder24h);
    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::Reminder24h);

    Http::assertSentCount(1);
});

// ---- Límites del plan ----

it('respeta el límite de mensajes del plan y avisa al 80 % y al 100 %', function () {
    Notification::fake();
    Http::fake(['graph.facebook.com/*' => Http::response(['messages' => [['id' => 'wamid.x']]])]);
    $this->business->plan->update(['max_messages_per_month' => 5]);
    MessageUsage::withoutGlobalScopes()->create(['business_id' => $this->business->id, 'period' => '2026-12', 'sent' => 3]);

    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::BookingConfirmation); // 4 de 5 → 80 %
    Notification::assertSentTo($this->owner, MessageLimitWarning::class, fn ($n) => $n->percent === 80);

    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::Reminder24h);       // 5 de 5
    SendAppointmentMessage::dispatchSync($this->appointment->id, MessageTemplate::Reminder2h);        // bloqueado

    expect(MessageLog::withoutGlobalScopes()->where('template', 'recordatorio_2h')->first()->status)->toBe(MessageStatus::BlockedByLimit)
        ->and(MessageUsage::withoutGlobalScopes()->value('sent'))->toBe(5);
    Notification::assertSentTo($this->owner, MessageLimitWarning::class, fn ($n) => $n->percent === 100);
    Notification::assertSentToTimes($this->owner, MessageLimitWarning::class, 2);
});

// ---- Recordatorios programados ----

it('no recuerda solicitudes que el negocio todavía no confirma', function () {
    Queue::fake();
    $this->appointment->forceFill(['created_at' => now()->subDays(2)])->save();
    $this->travelTo(sv('2026-12-07 10:00'));

    $this->artisan('recordatorios:enviar');
    Queue::assertNothingPushed();
});

it('encola el recordatorio de 24 horas una sola vez', function () {
    Queue::fake();
    $this->appointment->forceFill(['created_at' => now()->subDays(2), 'status' => AppointmentStatus::Confirmed])->save();
    $this->travelTo(sv('2026-12-07 10:00')); // 23 h antes

    $this->artisan('recordatorios:enviar')->assertSuccessful();
    $this->artisan('recordatorios:enviar')->assertSuccessful();

    Queue::assertPushed(SendAppointmentMessage::class, 1);
    Queue::assertPushed(SendAppointmentMessage::class, fn ($job) => $job->template === MessageTemplate::Reminder24h);
    expect($this->appointment->fresh()->reminder_24h_sent_at)->not->toBeNull();
});

it('no recuerda citas canceladas ni recién reservadas', function () {
    Queue::fake();
    $this->travelTo(sv('2026-12-07 10:00'));
    $this->appointment->forceFill(['created_at' => now()->subMinutes(5)])->save();

    $this->artisan('recordatorios:enviar');
    Queue::assertNothingPushed();

    $this->appointment->forceFill(['created_at' => now()->subDays(2), 'status' => AppointmentStatus::Cancelled])->save();
    $this->artisan('recordatorios:enviar');
    Queue::assertNothingPushed();
});

it('envía el recordatorio de 2 horas solo si el negocio lo tiene activo', function () {
    Queue::fake();
    $this->appointment->forceFill(['created_at' => now()->subDays(2), 'reminder_24h_sent_at' => now(), 'status' => AppointmentStatus::Confirmed])->save();
    $this->travelTo(sv('2026-12-08 07:30'));
    $this->business->update(['settings' => ['reminder_2h_enabled' => false]]);

    $this->artisan('recordatorios:enviar');
    Queue::assertNothingPushed();

    $this->business->update(['settings' => ['reminder_2h_enabled' => true]]);
    $this->artisan('recordatorios:enviar');
    Queue::assertPushed(SendAppointmentMessage::class, fn ($job) => $job->template === MessageTemplate::Reminder2h);
});
