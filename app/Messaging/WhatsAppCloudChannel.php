<?php

namespace App\Messaging;

use App\Models\Business;
use App\Models\WhatsappAccount;
use App\Support\Phone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** WhatsApp Cloud API de Meta, con el número propio de cada negocio. */
class WhatsAppCloudChannel implements MessagingChannel
{
    public function name(): string
    {
        return 'whatsapp';
    }

    public function isAvailableFor(Business $business): bool
    {
        return $business->hasWhatsapp();
    }

    public function estimatedCost(): float
    {
        return (float) config('whatsapp.cost_per_message');
    }

    public function sendTemplate(Business $business, OutgoingTemplate $message): SendResult
    {
        $account = $this->account($business);

        if (! $account) {
            return SendResult::failure('El negocio no tiene WhatsApp conectado.');
        }

        $components = [];

        if ($message->bodyParams !== []) {
            $components[] = [
                'type' => 'body',
                'parameters' => array_map(fn ($p) => ['type' => 'text', 'text' => (string) $p], $message->bodyParams),
            ];
        }

        foreach (array_values($message->quickReplies) as $index => $payload) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'quick_reply',
                'index' => (string) $index,
                'parameters' => [['type' => 'payload', 'payload' => $payload]],
            ];
        }

        if ($message->urlSuffix !== null) {
            $components[] = [
                'type' => 'button',
                'sub_type' => 'url',
                'index' => (string) count($message->quickReplies),
                'parameters' => [['type' => 'text', 'text' => $message->urlSuffix]],
            ];
        }

        return $this->post($account, [
            'messaging_product' => 'whatsapp',
            'to' => Phone::forWhatsapp($message->to),
            'type' => 'template',
            'template' => [
                'name' => $message->template->metaName(),
                'language' => ['code' => $account->template_language ?: config('whatsapp.default_language')],
                'components' => $components,
            ],
        ]);
    }

    public function sendText(Business $business, string $to, string $text): SendResult
    {
        $account = $this->account($business);

        if (! $account) {
            return SendResult::failure('El negocio no tiene WhatsApp conectado.');
        }

        return $this->post($account, [
            'messaging_product' => 'whatsapp',
            'to' => Phone::forWhatsapp($to),
            'type' => 'text',
            'text' => ['body' => $text, 'preview_url' => false],
        ]);
    }

    /**
     * Verifica las credenciales consultando el número en Meta.
     *
     * @return array{ok: bool, display_phone?: string, error?: string}
     */
    public function verifyCredentials(string $phoneNumberId, string $token): array
    {
        try {
            $response = $this->client($token)->get($this->url($phoneNumberId), [
                'fields' => 'display_phone_number,verified_name,quality_rating',
            ]);
        } catch (ConnectionException) {
            return ['ok' => false, 'error' => 'No pudimos comunicarnos con Meta. Intente de nuevo en unos minutos.'];
        }

        if ($response->failed()) {
            return ['ok' => false, 'error' => $this->humanError($response)];
        }

        return ['ok' => true, 'display_phone' => (string) $response->json('display_phone_number')];
    }

    protected function post(WhatsappAccount $account, array $payload): SendResult
    {
        if (config('whatsapp.fake')) {
            logger()->info('[WhatsApp simulado]', $payload);

            return SendResult::success('wamid.fake.'.bin2hex(random_bytes(8)), ['fake' => true]);
        }

        try {
            $response = $this->client($account->access_token)
                ->post($this->url($account->phone_number_id).'/messages', $payload);
        } catch (ConnectionException $e) {
            return SendResult::failure('Sin conexión con Meta: '.$e->getMessage(), null, true);
        }

        if ($response->successful()) {
            return SendResult::success($response->json('messages.0.id'), $response->json());
        }

        // 429 y 5xx son temporales: vale la pena reintentar.
        $retryable = $response->status() === 429 || $response->serverError();

        return SendResult::failure($this->humanError($response), $response->json(), $retryable);
    }

    protected function account(Business $business): ?WhatsappAccount
    {
        $account = WhatsappAccount::withoutGlobalScopes()->where('business_id', $business->id)->first();

        return $account?->isConnected() ? $account : null;
    }

    protected function client(string $token): PendingRequest
    {
        return Http::withToken($token)->acceptJson()->timeout(15)->connectTimeout(5);
    }

    protected function url(string $phoneNumberId): string
    {
        return rtrim(config('whatsapp.graph_url'), '/').'/'.config('whatsapp.graph_version').'/'.$phoneNumberId;
    }

    protected function humanError(Response $response): string
    {
        $code = $response->json('error.code');
        $message = (string) $response->json('error.message', 'Error desconocido');

        return match (true) {
            $code === 190 => 'El token de acceso de WhatsApp venció o no es válido.',
            $code === 131026 => 'El número del cliente no tiene WhatsApp.',
            $code === 132001 => 'La plantilla no existe o no está aprobada en Meta.',
            $code === 131047 => 'Pasaron más de 24 horas desde el último mensaje del cliente.',
            $code === 100 => 'Datos de conexión incorrectos (revise el ID del número).',
            default => "Meta respondió: {$message}",
        };
    }
}
