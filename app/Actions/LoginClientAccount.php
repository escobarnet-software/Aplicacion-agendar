<?php

namespace App\Actions;

use App\Models\ClientAccount;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;

/**
 * El cliente entra con su correo y su contraseña.
 * Devuelve null si entró, o el mensaje de error para mostrar.
 */
class LoginClientAccount
{
    public const MAX_ATTEMPTS = 5;

    public function handle(string $identifier, string $password): ?string
    {
        $account = static::find($identifier);

        // Límite por dispositivo (IP) y por cuenta: frena a quien prueba claves.
        $keys = ['client-login-ip:'.request()->ip(), 'client-login-id:'.($account?->id ?? sha1(strtolower(trim($identifier))))];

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

            return 'El correo o la contraseña no coinciden.';
        }

        if ($account->isRestricted()) {
            return $account->restrictionMessage();
        }

        foreach ($keys as $key) {
            RateLimiter::clear($key);
        }

        Auth::guard('client')->login($account, true);
        session()->regenerate();

        return null;
    }

    /** Busca la cuenta por correo (sin importar mayúsculas ni espacios). */
    public static function find(string $identifier): ?ClientAccount
    {
        $email = strtolower(trim($identifier));

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? ClientAccount::where('email', $email)->first() : null;
    }
}
