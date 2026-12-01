<?php

namespace App\Services;

use App\Mail\VerificationCodeMail;
use App\Models\ClientAccount;
use App\Support\Phone;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

/**
 * Códigos de 6 dígitos para confirmar que el correo y el teléfono son del cliente.
 * Se guardan cifrados, vencen en 15 minutos y permiten 5 intentos.
 */
class ClientVerification
{
    public const EMAIL = 'correo';

    public const PHONE = 'telefono';

    public const MINUTES = 15;

    public const MAX_ATTEMPTS = 5;

    /**
     * Envía un código nuevo a cada canal que falta verificar.
     * Devuelve los códigos en claro solo para mostrarlos en la demostración.
     *
     * @return array<string, string>|string códigos, o mensaje de error (espera para reenviar)
     */
    public function send(ClientAccount $client): array|string
    {
        $key = 'verify-send:'.$client->id;

        if (RateLimiter::tooManyAttempts($key, 5)) {
            return 'Ya pedimos varios códigos. Espere '.ceil(RateLimiter::availableIn($key) / 60).' minuto(s).';
        }

        if (RateLimiter::tooManyAttempts($key.':recent', 1)) {
            return 'Espere '.RateLimiter::availableIn($key.':recent').' segundos para pedir otro código.';
        }

        RateLimiter::hit($key, 3600);
        RateLimiter::hit($key.':recent', 60);

        $codes = [];

        if (! $client->email_verified_at && $client->email) {
            $codes[self::EMAIL] = $this->issue($client, self::EMAIL);
            try {
                Mail::to($client->email)->send(new VerificationCodeMail($client, $codes[self::EMAIL]));
            } catch (\Throwable $e) {
                report($e);
            }
        }

        if (! $client->phone_verified_at) {
            $codes[self::PHONE] = $this->issue($client, self::PHONE);
            $this->sendWhatsapp($client->phone, $codes[self::PHONE]);
        }

        return $codes;
    }

    protected function issue(ClientAccount $client, string $channel): string
    {
        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        DB::table('client_verification_codes')->updateOrInsert(
            ['client_account_id' => $client->id, 'channel' => $channel],
            ['code_hash' => Hash::make($code), 'expires_at' => now()->addMinutes(self::MINUTES), 'attempts' => 0, 'created_at' => now(), 'updated_at' => now()],
        );

        return $code;
    }

    /**
     * Revisa los códigos que el cliente escribió. Devuelve errores por canal (vacío = todo bien).
     *
     * @return array<string, string>
     */
    public function verify(ClientAccount $client, ?string $emailCode, ?string $phoneCode): array
    {
        $errors = [];

        foreach ([self::EMAIL => [$emailCode, 'email_verified_at'], self::PHONE => [$phoneCode, 'phone_verified_at']] as $channel => [$input, $column]) {
            if ($client->{$column}) {
                continue;
            }

            $row = DB::table('client_verification_codes')->where('client_account_id', $client->id)->where('channel', $channel)->first();
            $input = preg_replace('/\D/', '', (string) $input);
            $label = $channel === self::EMAIL ? 'del correo' : 'del WhatsApp';

            if (! $row) {
                $errors[$channel] = "Pida un código nuevo {$label}.";
            } elseif (now()->greaterThan($row->expires_at)) {
                $errors[$channel] = "El código {$label} venció. Toque «Enviar códigos de nuevo».";
            } elseif ($row->attempts >= self::MAX_ATTEMPTS) {
                $errors[$channel] = "Demasiados intentos con el código {$label}. Pida uno nuevo.";
            } elseif (strlen($input) !== 6) {
                $errors[$channel] = "Escriba los 6 números del código {$label}.";
            } elseif (! Hash::check($input, $row->code_hash)) {
                DB::table('client_verification_codes')->where('id', $row->id)->increment('attempts');
                $left = self::MAX_ATTEMPTS - $row->attempts - 1;
                $errors[$channel] = "El código {$label} no coincide. Le quedan {$left} intentos.";
            } else {
                $client->forceFill([$column => now()])->save();
                DB::table('client_verification_codes')->where('id', $row->id)->delete();
            }
        }

        return $errors;
    }

    /** Código por WhatsApp desde el número de la plataforma (plantilla de autenticación de Meta). */
    protected function sendWhatsapp(string $phone, string $code): void
    {
        $cfg = config('whatsapp.platform');

        if (config('whatsapp.fake') || empty($cfg['phone_number_id']) || empty($cfg['access_token'])) {
            logger()->info('[WhatsApp simulado] Código de verificación', ['to' => $phone]);

            return;
        }

        try {
            Http::withToken($cfg['access_token'])->timeout(15)
                ->post(rtrim(config('whatsapp.graph_url'), '/').'/'.config('whatsapp.graph_version').'/'.$cfg['phone_number_id'].'/messages', [
                    'messaging_product' => 'whatsapp',
                    'to' => Phone::forWhatsapp($phone),
                    'type' => 'template',
                    'template' => [
                        'name' => $cfg['code_template'],
                        'language' => ['code' => config('whatsapp.default_language', 'es')],
                        'components' => [
                            ['type' => 'body', 'parameters' => [['type' => 'text', 'text' => $code]]],
                            ['type' => 'button', 'sub_type' => 'url', 'index' => '0', 'parameters' => [['type' => 'text', 'text' => $code]]],
                        ],
                    ],
                ])->throw();
        } catch (ConnectionException|RequestException $e) {
            report($e);
        }
    }

    /** En la demostración no hay correo ni WhatsApp reales: se muestran los códigos en pantalla. */
    public static function showCodesOnScreen(): bool
    {
        return (bool) config('saas.show_codes', config('saas.demo'));
    }
}
