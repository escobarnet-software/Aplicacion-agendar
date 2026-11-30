<?php

namespace App\Support;

/**
 * Teléfonos de El Salvador: +503 seguido de 8 dígitos, iniciando en 2, 6 o 7.
 * Se guardan siempre en formato E.164 (+50370001234).
 */
class Phone
{
    public const PATTERN = '/^\+503[267]\d{7}$/';

    /** Normaliza "7000-1234", "503 7000 1234", "+503 7000-1234" → "+50370001234". */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $value);

        if (strlen($digits) === 11 && str_starts_with($digits, '503')) {
            $digits = substr($digits, 3);
        }

        if (strlen($digits) !== 8) {
            return null;
        }

        $e164 = '+503'.$digits;

        return preg_match(self::PATTERN, $e164) ? $e164 : null;
    }

    public static function isValid(?string $value): bool
    {
        return static::normalize($value) !== null;
    }

    /** "+50370001234" → "7000-1234" */
    public static function display(?string $e164): string
    {
        if (! $e164) {
            return '';
        }

        $digits = substr(preg_replace('/\D+/', '', $e164), -8);

        return substr($digits, 0, 4).'-'.substr($digits, 4);
    }

    /** Para la API de WhatsApp (sin "+"). */
    public static function forWhatsapp(string $e164): string
    {
        return ltrim($e164, '+');
    }
}
