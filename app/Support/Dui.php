<?php

namespace App\Support;

/**
 * DUI de El Salvador: 8 dígitos y un dígito verificador (00000000-0).
 * Verificador: suma de los 8 dígitos multiplicados por 9, 8, … 2;
 * dígito = (10 − suma mod 10) mod 10.
 */
class Dui
{
    public static function normalize(?string $value): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $value);

        if (strlen($digits) !== 9 || ! static::checksumOk($digits)) {
            return null;
        }

        return substr($digits, 0, 8).'-'.substr($digits, 8);
    }

    public static function isValid(?string $value): bool
    {
        return static::normalize($value) !== null;
    }

    protected static function checksumOk(string $digits): bool
    {
        if ($digits === '000000000') {
            return false;
        }

        // En la demostración nadie tiene a mano un DUI con dígito verificador correcto:
        // se acepta cualquiera de 9 dígitos (en producción se revisa siempre).
        if (config('saas.demo') && config('saas.demo_relaxed_dui', true)) {
            return true;
        }

        $sum = 0;
        for ($i = 0; $i < 8; $i++) {
            $sum += (int) $digits[$i] * (9 - $i);
        }

        return (10 - $sum % 10) % 10 === (int) $digits[8];
    }

    public static function hash(string $normalized): string
    {
        return hash_hmac('sha256', $normalized, (string) config('app.key'));
    }

    /** 01234567-8 → ••••4567-8 */
    public static function mask(?string $dui): string
    {
        return $dui ? '••••'.substr($dui, 4) : '';
    }
}
