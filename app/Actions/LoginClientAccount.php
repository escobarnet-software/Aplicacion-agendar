<?php

namespace App\Actions;

use App\Models\ClientAccount;
use App\Support\Dui;
use App\Support\Phone;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * El cliente entra con su teléfono o su DUI (no con correo).
 * Devuelve null si entró, o el mensaje de error para mostrar.
 */
class LoginClientAccount
{
    public const MAX_ATTEMPTS = 5;

    public function handle(string $identifier, string $password): ?string
    {
        $account = static::find($identifier);

        // Límite por dispositivo (IP) y por cuenta: frena a quien prueba claves.
        $keys = ['client-login-ip:'.request()->ip(), 'client-login-id:'.($account?->id ?? sha1(preg_replace('/\D/', '', $identifier)))];

        foreach ($keys as $key) {
            if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
                $minutes = (int) ceil(RateLimiter::availableIn($key) / 60);

                return "Demasiados intentos. Espere {$minutes} minuto(s) e intente de nuevo.";
            }
        }

        // Se compara la clave aunque la cuenta no exista, para no revelar qué teléfonos están registrados.
        $ok = Hash::check($password, $account?->password ?? '$2y$12$66OG3gCceVvfhAede1Wn1.xUPLxHCaCXaSxPrnzRoELruVJ6CpTtW');

        if (! $account || ! $ok) {
            foreach ($keys as $key) {
                RateLimiter::hit($key, 300);
            }

            return 'El teléfono/DUI o la contraseña no coinciden.';
        }

        if (! $account->is_active) {
            return 'Su cuenta está suspendida. Escriba al negocio o a soporte.';
        }

        foreach ($keys as $key) {
            RateLimiter::clear($key);
        }

        Auth::guard('client')->login($account, true);
        session()->regenerate();

        return null;
    }

    /** Busca la cuenta por DUI (9 dígitos) o por teléfono (8 dígitos, con o sin 503). */
    public static function find(string $identifier): ?ClientAccount
    {
        $digits = preg_replace('/\D/', '', $identifier);

        if (strlen($digits) === 9 && Dui::isValid($digits)) {
            return ClientAccount::findByDui($digits);
        }

        $phone = Phone::normalize($identifier);

        return $phone ? ClientAccount::where('phone', $phone)->first() : null;
    }
}
