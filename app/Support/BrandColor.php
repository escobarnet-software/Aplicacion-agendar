<?php

namespace App\Support;

/** Utilidades para que el color de marca de cada negocio siempre tenga contraste AA. */
class BrandColor
{
    public static function luminance(string $hex): float
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return 0.2;
        }

        $c = array_map(function ($v) {
            $v = hexdec($v) / 255;

            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, str_split($hex, 2));

        return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
    }

    public static function contrast(string $a, string $b): float
    {
        [$l1, $l2] = [static::luminance($a), static::luminance($b)];

        return (max($l1, $l2) + 0.05) / (min($l1, $l2) + 0.05);
    }

    /** Texto blanco o casi negro, el que contraste más sobre el color. */
    public static function inkOn(string $hex): string
    {
        return static::contrast($hex, '#ffffff') >= static::contrast($hex, '#0b0c0e') ? '#ffffff' : '#0b0c0e';
    }

    /** El color oscurecido lo necesario para leerse como texto sobre blanco (4.5:1). */
    public static function readableOnWhite(string $hex): string
    {
        $hex = ltrim($hex, '#');
        if (strlen($hex) !== 6) {
            return '#1d4ed8';
        }

        [$r, $g, $b] = array_map('hexdec', str_split($hex, 2));

        for ($i = 0; $i < 20 && static::contrast(sprintf('#%02x%02x%02x', $r, $g, $b), '#ffffff') < 4.5; $i++) {
            [$r, $g, $b] = [(int) ($r * 0.88), (int) ($g * 0.88), (int) ($b * 0.88)];
        }

        return sprintf('#%02x%02x%02x', $r, $g, $b);
    }
}
