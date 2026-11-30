<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessWhatsAppWebhook;
use App\Models\WhatsappAccount;
use App\Support\WebhookToken;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class WhatsAppWebhookController extends Controller
{
    /** Meta verifica la URL con un GET (hub.challenge). */
    public function verify(Request $request): Response
    {
        if ($request->query('hub_mode') === 'subscribe' && WebhookToken::isValid($request->query('hub_verify_token'))) {
            return response((string) $request->query('hub_challenge'), 200)->header('Content-Type', 'text/plain');
        }

        return response('Token de verificación inválido', 403);
    }

    /** Eventos de Meta: estados de entrega y respuestas a botones. */
    public function handle(Request $request): Response
    {
        $raw = $request->getContent();

        if (! $this->hasValidSignature($raw, (string) $request->header('X-Hub-Signature-256'))) {
            return response('Firma inválida', 403);
        }

        $payload = json_decode($raw, true);

        if (! is_array($payload) || ($payload['object'] ?? null) !== 'whatsapp_business_account') {
            return response('OK', 200);
        }

        // Responder rápido a Meta: el procesamiento va a la cola.
        ProcessWhatsAppWebhook::dispatch($payload);

        return response('OK', 200);
    }

    /**
     * La firma es HMAC-SHA256 del cuerpo con el secreto de la app.
     * Se acepta el secreto global (app de Escobar Net) o el de la app propia del negocio.
     */
    protected function hasValidSignature(string $raw, string $header): bool
    {
        if (! str_starts_with($header, 'sha256=')) {
            return false;
        }

        $signature = substr($header, 7);

        foreach ($this->candidateSecrets($raw) as $secret) {
            if (hash_equals(hash_hmac('sha256', $raw, $secret), $signature)) {
                return true;
            }
        }

        return false;
    }

    /** @return array<int, string> */
    protected function candidateSecrets(string $raw): array
    {
        $secrets = array_filter([config('whatsapp.app_secret')]);

        $payload = json_decode($raw, true);
        $phoneIds = collect($payload['entry'] ?? [])
            ->flatMap(fn ($e) => $e['changes'] ?? [])
            ->map(fn ($c) => $c['value']['metadata']['phone_number_id'] ?? null)
            ->filter()
            ->unique()
            ->take(5);

        if ($phoneIds->isNotEmpty()) {
            WhatsappAccount::withoutGlobalScopes()
                ->whereIn('phone_number_id', $phoneIds)
                ->get()
                ->each(function (WhatsappAccount $a) use (&$secrets) {
                    if ($a->app_secret) {
                        $secrets[] = $a->app_secret;
                    }
                });
        }

        return array_values(array_unique($secrets));
    }
}
