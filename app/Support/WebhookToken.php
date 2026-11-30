<?php

namespace App\Support;

use App\Models\Business;

/**
 * Token de verificación del webhook para negocios que usan su propia app de Meta.
 * Formato: "neg{id}-{firma}"; así se valida sin guardar nada extra.
 */
class WebhookToken
{
    public static function for(Business $business): string
    {
        return 'neg'.$business->id.'-'.substr(hash_hmac('sha256', 'webhook:'.$business->id, (string) config('app.key')), 0, 24);
    }

    public static function isValid(?string $token): bool
    {
        if (! $token) {
            return false;
        }

        $global = config('whatsapp.verify_token');

        if ($global && hash_equals($global, $token)) {
            return true;
        }

        if (! preg_match('/^neg(\d+)-[a-f0-9]{24}$/', $token, $m)) {
            return false;
        }

        $business = Business::find((int) $m[1]);

        return $business && hash_equals(static::for($business), $token);
    }
}
